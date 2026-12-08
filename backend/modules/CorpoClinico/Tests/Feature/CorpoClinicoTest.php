<?php

use Modules\CorpoClinico\Models\Especialidade;
use Modules\CorpoClinico\Models\EspecialidadeInstituicao;
use Modules\CorpoClinico\Models\Medico;
use Modules\Identidade\Models\User;
use Modules\Instituicoes\Enums\PapelMembro;
use Modules\Instituicoes\Models\Instituicao;
use Modules\Instituicoes\Models\Unidade;

function especialidade(string $nome = 'Cardiologia', string $codigo = 'COD-CARD'): Especialidade
{
    return Especialidade::query()->create(['nome' => $nome, 'codigo' => $codigo]);
}

function oferecer(Instituicao $instituicao, Especialidade $especialidade): EspecialidadeInstituicao
{
    return EspecialidadeInstituicao::query()->create(['instituicao_id' => $instituicao->id, 'especialidade_id' => $especialidade->id]);
}

function dadosMedico(array $especialidades, array $override = []): array
{
    return array_merge([
        'nome' => 'Dr. Mateus Ndongala',
        'numero_ordem' => 'minsa-9421',
        'vinculo' => 'efectivo',
        'especialidade_ids' => $especialidades,
    ], $override);
}

it('o super-admin gere o catálogo de especialidades', function () {
    $admin = User::factory()->superAdmin()->create();

    $this->actingAs($admin)->postJson('/api/v1/admin/especialidades', ['nome' => 'Cardiologia', 'codigo' => 'cod-card'])
        ->assertCreated()
        ->assertJsonPath('data.codigo', 'COD-CARD');

    $this->actingAs($admin)->postJson('/api/v1/admin/especialidades', ['nome' => 'Cardiologia', 'codigo' => 'X'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('nome');

    $this->actingAs(User::factory()->create())->postJson('/api/v1/admin/especialidades', ['nome' => 'X', 'codigo' => 'X'])
        ->assertForbidden();
});

it('a instituição activa especialidades do catálogo uma só vez', function () {
    $instituicao = Instituicao::factory()->create();
    $admin = staff($instituicao);
    $cardio = especialidade();
    $dados = ['especialidade_id' => $cardio->id, 'gabinete' => 'Gabinete 102', 'duracao_consulta_min' => 30, 'preco' => 25000];

    $this->actingAs(staff($instituicao, PapelMembro::Recepcionista))->postJson('/api/v1/instituicao/especialidades', $dados)->assertForbidden();

    $this->actingAs($admin)->postJson('/api/v1/instituicao/especialidades', $dados)
        ->assertCreated()
        ->assertJsonPath('data.especialidade.nome', 'Cardiologia')
        ->assertJsonPath('data.gabinete', 'Gabinete 102');

    $this->actingAs($admin)->postJson('/api/v1/instituicao/especialidades', $dados)->assertStatus(409);
});

it('regista médicos só com especialidades oferecidas e unidades da instituição', function () {
    $instituicao = Instituicao::factory()->create();
    $outra = Instituicao::factory()->create();
    $admin = staff($instituicao);
    $cardio = especialidade();
    $pediatria = especialidade('Pediatria', 'COD-PEDI');
    oferecer($instituicao, $cardio);
    $unidadeAlheia = Unidade::factory()->create(['instituicao_id' => $outra->id]);

    $this->actingAs($admin)->postJson('/api/v1/instituicao/medicos', dadosMedico([$pediatria->id]))
        ->assertUnprocessable();

    $this->actingAs($admin)->postJson('/api/v1/instituicao/medicos', dadosMedico([$cardio->id], ['unidade_id' => $unidadeAlheia->id]))
        ->assertUnprocessable();

    $this->actingAs($admin)->postJson('/api/v1/instituicao/medicos', dadosMedico([$cardio->id]))
        ->assertCreated()
        ->assertJsonPath('data.numero_ordem', 'MINSA-9421')
        ->assertJsonPath('data.especialidades.0.nome', 'Cardiologia');

    $this->actingAs($admin)->postJson('/api/v1/instituicao/medicos', dadosMedico([$cardio->id], ['nome' => 'Outro']))
        ->assertStatus(409);
});

it('cada instituição só vê os seus médicos', function () {
    $a = Instituicao::factory()->create();
    $b = Instituicao::factory()->create();
    Medico::factory()->create(['instituicao_id' => $a->id, 'nome' => 'Dr. A']);
    $medicoB = Medico::factory()->create(['instituicao_id' => $b->id, 'nome' => 'Dr. B']);
    $adminA = staff($a);

    $this->actingAs($adminA)->getJson('/api/v1/instituicao/medicos')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.nome', 'Dr. A');

    $this->actingAs($adminA)->getJson("/api/v1/instituicao/medicos/{$medicoB->id}")->assertNotFound();
});

it('a pesquisa pública só mostra médicos activos de instituições activas', function () {
    $cardio = especialidade();
    $activa = Instituicao::factory()->create(['provincia' => 'Benguela']);
    $pendente = Instituicao::factory()->pendente()->create();
    $m1 = Medico::factory()->create(['instituicao_id' => $activa->id, 'nome' => 'Dr. Visível']);
    $m1->especialidades()->attach($cardio);
    Medico::factory()->create(['instituicao_id' => $activa->id, 'nome' => 'Dr. Inactivo', 'activo' => false]);
    Medico::factory()->create(['instituicao_id' => $pendente->id, 'nome' => 'Dr. Pendente']);

    $this->getJson('/api/v1/medicos')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.nome', 'Dr. Visível')
        ->assertJsonPath('data.0.instituicao.nome', $activa->nome);

    $this->getJson("/api/v1/medicos?especialidade_id={$cardio->id}&provincia=Benguela")->assertJsonCount(1, 'data');
    $this->getJson('/api/v1/medicos?provincia=Luanda')->assertJsonCount(0, 'data');
});

it('a pesquisa pública mostra o preço e a duração da consulta de cada especialidade', function () {
    $c = cenarioConsulta();
    EspecialidadeInstituicao::query()->where('instituicao_id', $c['instituicao']->id)->update(['preco' => 15000, 'duracao_consulta_min' => 20]);

    $this->getJson("/api/v1/medicos/{$c['medico']->id}")
        ->assertOk()
        ->assertJsonPath('data.especialidades.0.nome', 'Cardiologia')
        ->assertJsonPath('data.especialidades.0.preco', '15000.00')
        ->assertJsonPath('data.especialidades.0.duracao_consulta_min', 20);

    $this->getJson('/api/v1/medicos?especialidade_id='.$c['especialidade']->id)
        ->assertOk()
        ->assertJsonPath('data.0.especialidades.0.preco', '15000.00');
});
