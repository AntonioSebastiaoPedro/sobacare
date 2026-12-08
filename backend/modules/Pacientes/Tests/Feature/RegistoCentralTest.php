<?php

use Illuminate\Support\Facades\DB;
use Modules\Identidade\Models\User;
use Modules\Instituicoes\Enums\PapelMembro;
use Modules\Instituicoes\Models\Instituicao;
use Modules\Pacientes\Models\Paciente;

beforeEach(function () {
    $this->instituicao = Instituicao::factory()->create();
    $this->recepcao = staff($this->instituicao, PapelMembro::Recepcionista);
});

function registarNaRecepcao($test, array $dados = []): array
{
    return $test->actingAs($test->recepcao)->postJson('/api/v1/instituicao/pacientes', array_merge(['nome' => 'Efraim Chilombo', 'telefone' => '+244923000222', 'convenio' => 'Unitel'], $dados))->assertCreated()->json('data');
}

it('mostra os indicadores do registo central', function () {
    registarNaRecepcao($this);
    registarNaRecepcao($this, ['nome' => 'Maria Ngola', 'telefone' => '+244923000333', 'convenio' => null]);

    $this->actingAs($this->recepcao)->getJson('/api/v1/instituicao/pacientes/estatisticas')
        ->assertOk()
        ->assertJsonPath('data.total', 2)
        ->assertJsonPath('data.novos_24h', 2)
        ->assertJsonPath('data.cobertura_convenios', 50);
});

it('a recepção corrige fichas registadas ao balcão, mas não as dos utentes com conta', function () {
    $balcao = registarNaRecepcao($this);
    expect($balcao['gerida_pelo_utente'])->toBeFalse();

    $this->actingAs($this->recepcao)->putJson("/api/v1/instituicao/pacientes/{$balcao['id']}", ['nome' => 'Efraim J. Chilombo', 'telefone' => '+244923000999'])
        ->assertOk()
        ->assertJsonPath('data.telefone', '+244923000999');

    $comConta = Paciente::factory()->create(['user_id' => User::factory()->create()->id]);
    DB::table('paciente_instituicao')->insert(['paciente_id' => $comConta->id, 'instituicao_id' => $this->instituicao->id]);

    $this->actingAs($this->recepcao)->getJson("/api/v1/instituicao/pacientes/{$comConta->id}")->assertOk()->assertJsonPath('data.gerida_pelo_utente', true);
    $this->actingAs($this->recepcao)->putJson("/api/v1/instituicao/pacientes/{$comConta->id}", ['nome' => 'Outro', 'telefone' => '+244923000111'])
        ->assertForbidden()
        ->assertJsonPath('code', 'FICHA_DO_UTENTE');
});

it('não mostra fichas de pacientes que a instituição não conhece', function () {
    $estranho = Paciente::factory()->create();

    $this->actingAs($this->recepcao)->getJson("/api/v1/instituicao/pacientes/{$estranho->id}")->assertNotFound();
});
