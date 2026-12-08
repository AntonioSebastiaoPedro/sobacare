<?php

use Illuminate\Support\Facades\Mail;
use Modules\Agenda\Enums\ModalidadeHorario;
use Modules\Agenda\Models\Horario;
use Modules\Instituicoes\Enums\PapelMembro;
use Modules\Notificacoes\Mail\NotificacaoMail;

beforeEach(function () {
    $this->c = cenarioConsulta();
    $this->admin = staff($this->c['instituicao']);
});

function vagasDoDia(array $c, string $dia): int
{
    return count(test()->getJson("/api/v1/medicos/{$c['medico']->id}/vagas?de={$dia}&ate={$dia}")->assertOk()->json('data'));
}

it('os feriados nacionais não têm vagas, salvo se a instituição abrir', function () {
    // Sexta 25/12/2026 (Natal) com turno.
    Horario::query()->create([
        'instituicao_id' => $this->c['instituicao']->id, 'medico_id' => $this->c['medico']->id, 'unidade_id' => $this->c['unidade']->id,
        'dia_semana' => 5, 'hora_inicio' => '08:00', 'hora_fim' => '10:00', 'duracao_slot_min' => 30, 'modalidade' => ModalidadeHorario::Presencial,
    ]);
    expect(vagasDoDia($this->c, '2026-12-25'))->toBe(0)
        ->and(vagasDoDia($this->c, '2026-12-18'))->toBe(4);

    $this->actingAs($this->admin)->putJson('/api/v1/instituicao/agenda/calendario/2026-12-25', ['tipo' => 'abre'])
        ->assertOk()
        ->assertJsonPath('data.feriado', 'Dia de Natal e da Família')
        ->assertJsonPath('data.fechado', false);
    expect(vagasDoDia($this->c, '2026-12-25'))->toBe(4);

    $this->actingAs($this->admin)->getJson('/api/v1/instituicao/agenda/calendario?ano=2026')
        ->assertOk()
        ->assertJsonCount(15, 'data')
        ->assertJsonFragment(['dia' => '2026-12-25', 'excepcao' => 'abre', 'fechado' => false]);
});

it('a instituição fecha um dia útil: sem vagas e os pacientes já marcados são avisados', function () {
    Mail::fake();
    $this->actingAs($this->c['utente'])->postJson('/api/v1/utente/marcacoes', pedidoMarcacao($this->c, '09:00'))->assertCreated();

    $this->actingAs($this->admin)->putJson('/api/v1/instituicao/agenda/calendario/2026-12-08', ['tipo' => 'fecha', 'motivo' => 'Inventário'])
        ->assertOk()
        ->assertJsonPath('data.fechado', true)
        ->assertJsonPath('data.motivo', 'Inventário');

    expect(vagasDoDia($this->c, '2026-12-08'))->toBe(0);
    Mail::assertSent(NotificacaoMail::class, fn (NotificacaoMail $m) => $m->hasTo('paulo@exemplo.ao')
        && str_contains(implode(' ', $m->mensagem->linhas), 'vai estar encerrada no dia da sua consulta'));

    $this->actingAs($this->admin)->deleteJson('/api/v1/instituicao/agenda/calendario/2026-12-08')
        ->assertOk()
        ->assertJsonPath('data.fechado', false);
    expect(vagasDoDia($this->c, '2026-12-08'))->toBe(7); // 8 vagas menos a consulta marcada
});

it('valida as alterações ao calendário', function () {
    $recepcao = staff($this->c['instituicao'], PapelMembro::Recepcionista);

    $this->actingAs($recepcao)->putJson('/api/v1/instituicao/agenda/calendario/2026-12-08', ['tipo' => 'fecha'])->assertForbidden();
    $this->actingAs($this->admin)->putJson('/api/v1/instituicao/agenda/calendario/2026-12-08', ['tipo' => 'abre'])->assertUnprocessable();
    $this->actingAs($this->admin)->putJson('/api/v1/instituicao/agenda/calendario/2026-12-25', ['tipo' => 'fecha'])->assertUnprocessable();
    $this->actingAs($this->admin)->putJson('/api/v1/instituicao/agenda/calendario/2026-12-01', ['tipo' => 'fecha'])->assertUnprocessable();
    $this->actingAs($this->admin)->deleteJson('/api/v1/instituicao/agenda/calendario/2026-12-09')->assertNotFound();
});
