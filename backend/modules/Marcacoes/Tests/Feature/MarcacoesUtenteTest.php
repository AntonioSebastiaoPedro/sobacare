<?php

use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Modules\CorpoClinico\Models\Especialidade;
use Modules\Identidade\Models\User;
use Modules\Marcacoes\Events\MarcacaoCancelada;
use Modules\Marcacoes\Events\MarcacaoCriada;
use Modules\Marcacoes\Events\MarcacaoReagendada;
use Modules\Marcacoes\Models\Marcacao;
use Modules\Pacientes\Models\Paciente;

beforeEach(function () {
    $this->c = cenarioConsulta();
});

it('o utente marca uma consulta: fica pendente e a vaga desaparece', function () {
    Event::fake([MarcacaoCriada::class]);

    $this->actingAs($this->c['utente'])->postJson('/api/v1/utente/marcacoes', pedidoMarcacao($this->c))
        ->assertCreated()
        ->assertJsonPath('data.estado', 'pendente')
        ->assertJsonPath('data.medico.nome', 'Dr. Mateus Ndongala')
        ->assertJsonPath('data.especialidade.gabinete', 'Gabinete 102')
        ->assertJsonPath('data.fim', '2026-12-08T09:30:00+01:00');

    Event::assertDispatched(MarcacaoCriada::class, fn ($e) => $e->marcacao->pacienteNome === 'Paulo Gaspar');

    $vagas = $this->getJson("/api/v1/medicos/{$this->c['medico']->id}/vagas?de=2026-12-08&ate=2026-12-08")->json('data');
    expect(array_column($vagas, 'inicio'))->not->toContain('2026-12-08T09:00:00+01:00')->toHaveCount(7);
});

it('o mesmo pedido repetido (Idempotency-Key) não cria duas marcações', function () {
    $pedido = fn () => $this->actingAs($this->c['utente'])->withHeader('Idempotency-Key', 'abc-123')->postJson('/api/v1/utente/marcacoes', pedidoMarcacao($this->c));

    $primeiro = $pedido()->assertCreated()->json('data.id');
    $segundo = $pedido()->assertCreated()->json('data.id');

    expect($segundo)->toBe($primeiro)->and(Marcacao::query()->count())->toBe(1);
});

it('não marca um horário ocupado, fora da escala ou para pacientes alheios', function () {
    $this->actingAs($this->c['utente'])->postJson('/api/v1/utente/marcacoes', pedidoMarcacao($this->c))->assertCreated();

    $outro = User::factory()->create();
    $pacienteOutro = Paciente::factory()->create(['user_id' => $outro->id]);
    $this->actingAs($outro)->postJson('/api/v1/utente/marcacoes', pedidoMarcacao($this->c, override: ['paciente_id' => $pacienteOutro->id]))
        ->assertStatus(409)
        ->assertJsonPath('code', 'VAGA_INDISPONIVEL');

    $this->actingAs($outro)->postJson('/api/v1/utente/marcacoes', pedidoMarcacao($this->c, '13:00', ['paciente_id' => $pacienteOutro->id]))
        ->assertStatus(409);

    $this->actingAs($outro)->postJson('/api/v1/utente/marcacoes', pedidoMarcacao($this->c, '10:00'))
        ->assertForbidden();
});

it('valida especialidade e modalidade pelo corpo clínico', function () {
    $this->actingAs($this->c['utente'])->postJson('/api/v1/utente/marcacoes', pedidoMarcacao($this->c, override: ['modalidade' => 'teleconsulta']))
        ->assertUnprocessable();

    $outraEspecialidade = Especialidade::query()->create(['nome' => 'Pediatria', 'codigo' => 'COD-PEDI']);
    $this->actingAs($this->c['utente'])->postJson('/api/v1/utente/marcacoes', pedidoMarcacao($this->c, override: ['especialidade_id' => $outraEspecialidade->id]))
        ->assertUnprocessable();
});

it('o índice único parcial impede duas consultas activas do mesmo médico à mesma hora', function () {
    $base = [
        'instituicao_id' => $this->c['instituicao']->id, 'medico_id' => $this->c['medico']->id,
        'especialidade_id' => $this->c['especialidade']->id, 'paciente_id' => $this->c['paciente']->id,
        'canal' => 'portal_utente', 'inicio' => '2026-12-08 09:00', 'fim' => '2026-12-08 09:30', 'modalidade' => 'presencial',
    ];
    Marcacao::query()->create([...$base, 'codigo' => 'MC-AAAAAA', 'estado' => 'cancelada']);
    Marcacao::query()->create([...$base, 'codigo' => 'MC-BBBBBB', 'estado' => 'pendente']);

    expect(fn () => Marcacao::query()->create([...$base, 'codigo' => 'MC-CCCCCC', 'estado' => 'confirmada']))
        ->toThrow(UniqueConstraintViolationException::class);
});

it('lista as próximas, cancela dentro do prazo e recusa fora do prazo', function () {
    $id = $this->actingAs($this->c['utente'])->postJson('/api/v1/utente/marcacoes', pedidoMarcacao($this->c))->json('data.id');

    $this->actingAs($this->c['utente'])->getJson('/api/v1/utente/marcacoes?tipo=proximas')->assertJsonCount(1, 'data');
    $this->actingAs($this->c['utente'])->getJson('/api/v1/utente/marcacoes/resumo')->assertJsonPath('data.proximas', 1);

    Carbon::setTestNow('2026-12-08 08:00');
    CarbonImmutable::setTestNow('2026-12-08 08:00');
    $this->actingAs($this->c['utente'])->patchJson("/api/v1/utente/marcacoes/{$id}/cancelar")
        ->assertUnprocessable()
        ->assertJsonPath('code', 'FORA_DO_PRAZO');

    Carbon::setTestNow('2026-12-07 10:00');
    CarbonImmutable::setTestNow('2026-12-07 10:00');
    Event::fake([MarcacaoCancelada::class]);
    $this->actingAs($this->c['utente'])->patchJson("/api/v1/utente/marcacoes/{$id}/cancelar", ['motivo' => 'Viagem'])
        ->assertOk()
        ->assertJsonPath('data.estado', 'cancelada');
    Event::assertDispatched(MarcacaoCancelada::class);

    $this->actingAs($this->c['utente'])->getJson('/api/v1/utente/marcacoes?tipo=canceladas')->assertJsonCount(1, 'data');
});

it('reagenda: nova marcação no novo horário e a anterior cancelada', function () {
    Event::fake([MarcacaoReagendada::class]);
    $id = $this->actingAs($this->c['utente'])->postJson('/api/v1/utente/marcacoes', pedidoMarcacao($this->c))->json('data.id');

    $nova = $this->actingAs($this->c['utente'])->patchJson("/api/v1/utente/marcacoes/{$id}/reagendar", ['inicio' => '2026-12-08T11:00:00+01:00'])
        ->assertOk()
        ->assertJsonPath('data.inicio', '2026-12-08T11:00:00+01:00')
        ->assertJsonPath('data.reagendada_de_id', $id);

    expect(Marcacao::query()->find($id)->estado->value)->toBe('cancelada');
    Event::assertDispatched(MarcacaoReagendada::class, fn ($e) => $e->marcacao->id === $nova->json('data.id') && str_starts_with($e->inicioAnterior, '2026-12-08T09:00'));
});

it('o utente não vê marcações de outros', function () {
    $id = $this->actingAs($this->c['utente'])->postJson('/api/v1/utente/marcacoes', pedidoMarcacao($this->c))->json('data.id');

    $this->actingAs(User::factory()->create())->getJson("/api/v1/utente/marcacoes/{$id}")->assertNotFound();
});

it('as consultas de um dependente arquivado continuam no histórico e na exportação, mas sem novas marcações', function () {
    $dependente = Paciente::factory()->create(['titular_id' => $this->c['paciente']->id, 'nome' => 'Moisés Gaspar', 'parentesco' => 'Filho']);
    $id = $this->actingAs($this->c['utente'])->postJson('/api/v1/utente/marcacoes', pedidoMarcacao($this->c, '09:00', ['paciente_id' => $dependente->id]))->json('data.id');
    $futura = $this->actingAs($this->c['utente'])->postJson('/api/v1/utente/marcacoes', pedidoMarcacao($this->c, '11:00', ['paciente_id' => $dependente->id]))->json('data.id');

    $this->actingAs($this->c['utente'])->deleteJson("/api/v1/utente/dependentes/{$dependente->id}")->assertNoContent();

    // Ainda visíveis e canceláveis, mas sem reagendar nem marcar de novo.
    $this->actingAs($this->c['utente'])->getJson('/api/v1/utente/marcacoes?tipo=proximas')->assertOk()->assertJsonCount(2, 'data');
    $this->actingAs($this->c['utente'])->getJson("/api/v1/utente/marcacoes/{$id}")->assertOk()->assertJsonPath('data.paciente.nome', 'Moisés Gaspar');
    $this->actingAs($this->c['utente'])->patchJson("/api/v1/utente/marcacoes/{$id}/reagendar", ['inicio' => '2026-12-08T10:00:00+01:00'])->assertNotFound();
    $this->actingAs($this->c['utente'])->postJson('/api/v1/utente/marcacoes', pedidoMarcacao($this->c, '10:00', ['paciente_id' => $dependente->id]))->assertForbidden();
    $this->actingAs($this->c['utente'])->patchJson("/api/v1/utente/marcacoes/{$futura}/cancelar", ['motivo' => 'Já não precisa'])->assertOk();

    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-09 08:00'));
    Carbon::setTestNow(Carbon::parse('2026-12-09 08:00'));
    $this->actingAs($this->c['utente'])->getJson('/api/v1/utente/marcacoes?tipo=passadas')
        ->assertOk()
        ->assertJsonPath('data.0.id', $id);

    $exportacao = $this->actingAs($this->c['utente'])->getJson('/api/v1/conta/exportar')->assertOk()->json();
    expect(collect($exportacao['consultas'] ?? $exportacao['data']['consultas'] ?? [])->pluck('paciente')->all())->toContain('Moisés Gaspar');
});
