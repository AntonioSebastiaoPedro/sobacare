<?php

use Illuminate\Support\Facades\Mail;
use Modules\Agenda\Models\Bloqueio;
use Modules\Identidade\Models\User;
use Modules\Marcacoes\Models\EntradaListaEspera;
use Modules\Notificacoes\Mail\NotificacaoMail;
use Modules\Pacientes\Models\Paciente;

beforeEach(function () {
    $this->c = cenarioConsulta();
    $this->outro = User::factory()->create(['nome' => 'Rosa Mbala', 'email' => 'rosa@exemplo.ao', 'telefone' => '+244923000111']);
    $this->outroPaciente = Paciente::factory()->create(['user_id' => $this->outro->id, 'nome' => 'Rosa Mbala', 'email' => 'rosa@exemplo.ao']);
});

function inscricao(array $c, string $pacienteId, array $override = []): array
{
    return array_merge([
        'paciente_id' => $pacienteId, 'medico_id' => $c['medico']->id, 'especialidade_id' => $c['especialidade']->id,
        'modalidade' => 'presencial', 'de' => '2026-12-07', 'ate' => '2026-12-20',
    ], $override);
}

it('avisa quem está na lista de espera quando uma consulta é cancelada', function () {
    Mail::fake();
    $id = $this->actingAs($this->c['utente'])->postJson('/api/v1/utente/marcacoes', pedidoMarcacao($this->c, '09:00'))->json('data.id');
    $this->actingAs($this->outro)->postJson('/api/v1/utente/lista-espera', inscricao($this->c, $this->outroPaciente->id))
        ->assertCreated()
        ->assertJsonPath('data.medico.nome', 'Dr. Mateus Ndongala')
        ->assertJsonPath('data.especialidade.nome', 'Cardiologia');

    $this->actingAs($this->c['utente'])->patchJson("/api/v1/utente/marcacoes/{$id}/cancelar", ['motivo' => 'Viagem'])->assertOk();

    Mail::assertSent(NotificacaoMail::class, fn (NotificacaoMail $m) => $m->hasTo('rosa@exemplo.ao')
        && str_starts_with($m->mensagem->assunto, 'Vagou um horário: Cardiologia')
        && str_contains((string) $m->mensagem->accaoUrl, 'medico='.$this->c['medico']->id)
        && str_contains((string) $m->mensagem->accaoUrl, 'inicio=2026-12-08T09%3A00%3A00%2B01%3A00'));
    Mail::assertNotSent(NotificacaoMail::class, fn (NotificacaoMail $m) => $m->hasTo('paulo@exemplo.ao') && str_starts_with($m->mensagem->assunto, 'Vagou'));
    expect(EntradaListaEspera::query()->sole()->ultimo_aviso_em)->not->toBeNull();

    // Quem marca com o médico sai da lista.
    $this->actingAs($this->outro)->postJson('/api/v1/utente/marcacoes', pedidoMarcacao($this->c, '09:00', ['paciente_id' => $this->outroPaciente->id]))->assertCreated();
    expect(EntradaListaEspera::query()->count())->toBe(0);
});

it('não avisa se o horário cancelado não ficou livre nem fora do período pedido', function () {
    Mail::fake();
    $id = $this->actingAs($this->c['utente'])->postJson('/api/v1/utente/marcacoes', pedidoMarcacao($this->c, '09:00'))->json('data.id');
    $this->actingAs($this->outro)->postJson('/api/v1/utente/lista-espera', inscricao($this->c, $this->outroPaciente->id))->assertCreated();
    Bloqueio::query()->create([
        'instituicao_id' => $this->c['instituicao']->id, 'medico_id' => $this->c['medico']->id, 'inicio' => '2026-12-08 08:00', 'fim' => '2026-12-08 12:00',
    ]);

    $this->actingAs($this->c['utente'])->patchJson("/api/v1/utente/marcacoes/{$id}/cancelar", ['motivo' => 'Viagem'])->assertOk();
    Mail::assertNotSent(NotificacaoMail::class, fn (NotificacaoMail $m) => str_starts_with($m->mensagem->assunto, 'Vagou'));

    EntradaListaEspera::query()->update(['de' => '2026-12-09']);
    Bloqueio::query()->delete();
    $id = $this->actingAs($this->c['utente'])->postJson('/api/v1/utente/marcacoes', pedidoMarcacao($this->c, '10:00'))->json('data.id');
    $this->actingAs($this->c['utente'])->patchJson("/api/v1/utente/marcacoes/{$id}/cancelar", ['motivo' => 'Viagem'])->assertOk();
    Mail::assertNotSent(NotificacaoMail::class, fn (NotificacaoMail $m) => str_starts_with($m->mensagem->assunto, 'Vagou'));
});

it('o utente gere as suas inscrições e não inscreve quem não representa', function () {
    $this->actingAs($this->outro)->postJson('/api/v1/utente/lista-espera', inscricao($this->c, $this->c['paciente']->id))->assertForbidden();
    $this->actingAs($this->outro)->postJson('/api/v1/utente/lista-espera', inscricao($this->c, $this->outroPaciente->id, ['de' => '2026-12-01']))->assertUnprocessable();

    $id = $this->actingAs($this->outro)->postJson('/api/v1/utente/lista-espera', inscricao($this->c, $this->outroPaciente->id))->json('data.id');
    // Inscrever-se de novo com o mesmo médico actualiza a inscrição.
    $this->actingAs($this->outro)->postJson('/api/v1/utente/lista-espera', inscricao($this->c, $this->outroPaciente->id, ['ate' => '2026-12-31']))
        ->assertCreated()
        ->assertJsonPath('data.id', $id)
        ->assertJsonPath('data.ate', '2026-12-31');

    $this->actingAs($this->c['utente'])->getJson('/api/v1/utente/lista-espera')->assertOk()->assertJsonCount(0, 'data');
    $this->actingAs($this->c['utente'])->deleteJson("/api/v1/utente/lista-espera/{$id}")->assertNotFound();

    $this->actingAs($this->outro)->getJson('/api/v1/utente/lista-espera')->assertOk()->assertJsonCount(1, 'data');
    $this->actingAs($this->outro)->deleteJson("/api/v1/utente/lista-espera/{$id}")->assertNoContent();
    expect(EntradaListaEspera::query()->count())->toBe(0);
});
