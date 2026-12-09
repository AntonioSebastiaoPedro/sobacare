<?php

use Modules\Auditoria\Models\RegistoAuditoria;
use Modules\Instituicoes\Enums\PapelMembro;
use Modules\Marcacoes\Models\Marcacao;
use Modules\Pacientes\Contracts\PacienteDirectory;
use Modules\Pacientes\Models\Paciente;

beforeEach(function () {
    $this->c = cenarioConsulta();
    $this->admin = staff($this->c['instituicao']);
    $this->recepcao = staff($this->c['instituicao'], PapelMembro::Recepcionista);
    $vinculo = fn (Paciente $p) => app(PacienteDirectory::class)->vincularInstituicao($p->id, $this->c['instituicao']->id);

    $this->a = Paciente::factory()->create(['nome' => 'Efraim Chilombo', 'bi' => null, 'telefone' => '+244923000222', 'data_nascimento' => '1980-03-01', 'email' => null, 'convenio' => 'Unitel', 'user_id' => null, 'titular_id' => null]);
    $this->b = Paciente::factory()->create(['nome' => 'efraim chilombo', 'bi' => '0012345LA042', 'telefone' => '+244923000999', 'data_nascimento' => '1980-03-01', 'email' => 'efraim@exemplo.ao', 'convenio' => null, 'user_id' => null, 'titular_id' => null]);
    $vinculo($this->a);
    $vinculo($this->b);
});

it('sugere fichas duplicadas sem conta (mesmo nome e nascimento, ou mesmo telefone)', function () {
    $c = Paciente::factory()->create(['nome' => 'Outra Pessoa', 'telefone' => '+244923000222', 'bi' => null, 'data_nascimento' => '1990-01-01', 'user_id' => null, 'titular_id' => null]);
    app(PacienteDirectory::class)->vincularInstituicao($c->id, $this->c['instituicao']->id);

    $res = $this->actingAs($this->admin)->getJson('/api/v1/instituicao/pacientes/duplicados')->assertOk();
    $motivos = collect($res->json('data'))->map(fn ($p) => $p['motivo'])->sort()->values()->all();

    expect($motivos)->toBe(['nome_nascimento', 'telefone']);
    // Fichas com conta (o utente do cenário) nunca são sugeridas.
    $this->actingAs($this->recepcao)->getJson('/api/v1/instituicao/pacientes/duplicados')->assertForbidden();
});

it('funde duas fichas: completa a principal, passa as consultas e arquiva o duplicado', function () {
    $this->actingAs($this->recepcao)->postJson('/api/v1/instituicao/marcacoes', [
        'paciente_id' => $this->b->id, 'medico_id' => $this->c['medico']->id, 'especialidade_id' => $this->c['especialidade']->id,
        'inicio' => '2026-12-08T09:00:00+01:00', 'modalidade' => 'presencial',
    ])->assertCreated();

    $this->actingAs($this->admin)->postJson('/api/v1/instituicao/pacientes/fundir', [
        'principal_id' => $this->a->id, 'duplicado_id' => $this->b->id, 'manter' => ['telefone' => 'principal', 'nome' => 'duplicado'],
    ])
        ->assertOk()
        ->assertJsonPath('data.id', $this->a->id)
        ->assertJsonPath('data.nome', 'efraim chilombo')            // escolhido do duplicado
        ->assertJsonPath('data.telefone', '+244923000222')        // da principal
        ->assertJsonPath('data.bi', '0012345LA042')                // só o duplicado tinha
        ->assertJsonPath('data.email', 'efraim@exemplo.ao')
        ->assertJsonPath('data.convenio', 'Unitel');

    expect(Marcacao::query()->sole()->paciente_id)->toBe($this->a->id)
        ->and(Paciente::query()->find($this->b->id))->toBeNull()
        ->and(Paciente::withTrashed()->find($this->b->id)->fundido_em_id)->toBe($this->a->id)
        ->and(RegistoAuditoria::query()->where('accao', 'paciente.fundido')->count())->toBe(1);
});

it('recusa fundir fichas com conta, B.I. diferentes ou de outra instituição', function () {
    app(PacienteDirectory::class)->vincularInstituicao($this->c['paciente']->id, $this->c['instituicao']->id);
    $this->actingAs($this->admin)->postJson('/api/v1/instituicao/pacientes/fundir', ['principal_id' => $this->a->id, 'duplicado_id' => $this->c['paciente']->id])
        ->assertForbidden()->assertJsonPath('code', 'FICHA_DO_UTENTE');

    $this->a->update(['bi' => '0099999LA001']);
    $this->actingAs($this->admin)->postJson('/api/v1/instituicao/pacientes/fundir', ['principal_id' => $this->a->id, 'duplicado_id' => $this->b->id])
        ->assertUnprocessable()->assertJsonPath('code', 'BI_DIFERENTE');

    $estranha = Paciente::factory()->create(['user_id' => null, 'titular_id' => null]);
    $this->actingAs($this->admin)->postJson('/api/v1/instituicao/pacientes/fundir', ['principal_id' => $this->a->id, 'duplicado_id' => $estranha->id])->assertNotFound();
    $this->actingAs($this->admin)->postJson('/api/v1/instituicao/pacientes/fundir', ['principal_id' => $this->a->id, 'duplicado_id' => $this->a->id])->assertUnprocessable();
    $this->actingAs($this->recepcao)->postJson('/api/v1/instituicao/pacientes/fundir', ['principal_id' => $this->a->id, 'duplicado_id' => $this->b->id])->assertForbidden();
});
