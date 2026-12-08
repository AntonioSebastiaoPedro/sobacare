<?php

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;
use Modules\Agenda\Models\Horario;
use Modules\CorpoClinico\Models\Medico;
use Modules\Identidade\Models\User;
use Modules\Instituicoes\Models\Membro;

beforeEach(function () {
    $this->c = cenarioConsulta();
    $this->admin = staff($this->c['instituicao']);
});

it('o administrador dá acesso ao portal a um médico', function () {
    Notification::fake();

    $this->actingAs($this->admin)->postJson("/api/v1/instituicao/medicos/{$this->c['medico']->id}/acesso", ['email' => 'Mateus@Clinica.ao'])
        ->assertOk()
        ->assertJsonPath('data.tem_acesso', true);

    $user = User::query()->where('email', 'mateus@clinica.ao')->sole();
    expect($this->c['medico']->refresh()->user_id)->toBe($user->id)
        ->and(Membro::query()->where('user_id', $user->id)->sole()->papel->value)->toBe('medico');
    Notification::assertSentTo($user, ResetPassword::class);

    // Repetir não duplica nada.
    $this->actingAs($this->admin)->postJson("/api/v1/instituicao/medicos/{$this->c['medico']->id}/acesso", ['email' => 'mateus@clinica.ao'])->assertOk();
    expect(Membro::query()->where('user_id', $user->id)->count())->toBe(1);
});

it('o médico só vê e gere as suas consultas', function () {
    $outroMedico = Medico::factory()->create(['instituicao_id' => $this->c['instituicao']->id, 'unidade_id' => $this->c['unidade']->id]);
    $outroMedico->especialidades()->attach($this->c['especialidade']);
    Horario::query()->create([
        'instituicao_id' => $this->c['instituicao']->id, 'medico_id' => $outroMedico->id, 'unidade_id' => $this->c['unidade']->id,
        'dia_semana' => 2, 'hora_inicio' => '08:00', 'hora_fim' => '12:00', 'duracao_slot_min' => 30, 'modalidade' => 'presencial',
    ]);

    $minha = $this->actingAs($this->c['utente'])->postJson('/api/v1/utente/marcacoes', pedidoMarcacao($this->c))->json('data.id');
    $alheia = $this->actingAs($this->c['utente'])->postJson('/api/v1/utente/marcacoes', pedidoMarcacao($this->c, '10:00', ['medico_id' => $outroMedico->id]))->json('data.id');

    Notification::fake();
    $this->actingAs($this->admin)->postJson("/api/v1/instituicao/medicos/{$this->c['medico']->id}/acesso", ['email' => 'mateus@clinica.ao']);
    $medicoUser = User::query()->where('email', 'mateus@clinica.ao')->sole();

    $this->actingAs($medicoUser)->getJson('/api/v1/instituicao/marcacoes?data=2026-12-08')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $minha);
    $this->actingAs($medicoUser)->getJson('/api/v1/instituicao/marcacoes/resumo?data=2026-12-08')->assertJsonPath('data.total', 1);
    $this->actingAs($medicoUser)->patchJson("/api/v1/instituicao/marcacoes/{$alheia}/confirmar")->assertNotFound();
    $this->actingAs($medicoUser)->patchJson("/api/v1/instituicao/marcacoes/{$minha}/confirmar")->assertOk();
});

it('filtra por paciente e devolve a última consulta de cada um', function () {
    $id = $this->actingAs($this->c['utente'])->postJson('/api/v1/utente/marcacoes', pedidoMarcacao($this->c))->json('data.id');
    $this->actingAs($this->c['utente'])->postJson('/api/v1/utente/marcacoes', pedidoMarcacao($this->c, '11:00'))->assertCreated();
    $paciente = $this->c['paciente']->id;

    $this->actingAs($this->admin)->getJson("/api/v1/instituicao/marcacoes?paciente_id={$paciente}")
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.inicio', '2026-12-08T11:00:00+01:00');

    $this->actingAs($this->admin)->getJson("/api/v1/instituicao/marcacoes/ultimas?pacientes[]={$paciente}")
        ->assertOk()
        ->assertJsonPath("data.{$paciente}.inicio", '2026-12-08T11:00:00+01:00');

    expect($id)->not->toBeNull();
});

it('a lista de médicos indica qual é o do próprio utilizador (agenda do médico abre no próprio)', function () {
    $conta = User::factory()->staff()->create();
    Membro::query()->create(['instituicao_id' => $this->c['instituicao']->id, 'user_id' => $conta->id, 'papel' => 'medico']);
    $this->c['medico']->update(['user_id' => $conta->id]);
    $outro = Medico::factory()->create(['instituicao_id' => $this->c['instituicao']->id, 'unidade_id' => $this->c['unidade']->id]);

    $medicos = collect($this->actingAs($conta)->getJson('/api/v1/instituicao/medicos')->assertOk()->json('data'))->keyBy('id');

    expect($medicos[$this->c['medico']->id]['sou_eu'])->toBeTrue()
        ->and($medicos[$outro->id]['sou_eu'])->toBeFalse();
});
