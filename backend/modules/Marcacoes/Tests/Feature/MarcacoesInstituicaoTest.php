<?php

use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Modules\Instituicoes\Broadcasting\InstituicaoChannel;
use Modules\Instituicoes\Enums\PapelMembro;
use Modules\Instituicoes\Models\Instituicao;
use Modules\Marcacoes\Broadcasting\MarcacaoActualizada;
use Modules\Marcacoes\Events\LembreteConsultaDevido;
use Modules\Marcacoes\Models\Marcacao;
use Modules\Pacientes\Models\Paciente;

beforeEach(function () {
    $this->c = cenarioConsulta();
    $this->recepcao = staff($this->c['instituicao'], PapelMembro::Recepcionista);
});

it('a recepção regista um paciente e marca já confirmado', function () {
    $paciente = $this->actingAs($this->recepcao)->postJson('/api/v1/instituicao/pacientes', ['nome' => 'Bento Gonçalves', 'telefone' => '+244 923 110 442', 'bi' => '002931LA044'])
        ->assertCreated()
        ->assertJsonPath('data.processo', fn ($p) => str_starts_with($p, 'SOBA-'))
        ->json('data');

    $this->actingAs($this->recepcao)->postJson('/api/v1/instituicao/marcacoes', pedidoMarcacao($this->c, override: ['paciente_id' => $paciente['id']]))
        ->assertCreated()
        ->assertJsonPath('data.estado', 'confirmada')
        ->assertJsonPath('data.canal', 'recepcao')
        ->assertJsonPath('data.paciente.nome', 'Bento Gonçalves');

    $this->actingAs($this->recepcao)->getJson('/api/v1/instituicao/marcacoes?data=2026-12-08')->assertJsonCount(1, 'data');
    $this->actingAs($this->recepcao)->getJson('/api/v1/instituicao/marcacoes/resumo?data=2026-12-08')
        ->assertJsonPath('data.confirmada', 1)
        ->assertJsonPath('data.total', 1);
});

it('só marca pacientes conhecidos e médicos da própria instituição', function () {
    $estranho = Paciente::factory()->create();
    $this->actingAs($this->recepcao)->postJson('/api/v1/instituicao/marcacoes', pedidoMarcacao($this->c, override: ['paciente_id' => $estranho->id]))
        ->assertNotFound();

    $outra = Instituicao::factory()->create();
    $this->actingAs(staff($outra, PapelMembro::Recepcionista))->getJson('/api/v1/instituicao/pacientes')->assertJsonCount(0, 'data');
});

it('confirma pedidos do portal, cancela com motivo e não fecha antes da hora', function () {
    $id = $this->actingAs($this->c['utente'])->postJson('/api/v1/utente/marcacoes', pedidoMarcacao($this->c))->json('data.id');

    $this->actingAs($this->recepcao)->patchJson("/api/v1/instituicao/marcacoes/{$id}/confirmar")
        ->assertOk()
        ->assertJsonPath('data.estado', 'confirmada');
    $this->actingAs($this->recepcao)->patchJson("/api/v1/instituicao/marcacoes/{$id}/confirmar")->assertStatus(409);

    $this->actingAs($this->recepcao)->patchJson("/api/v1/instituicao/marcacoes/{$id}/fechar", ['resultado' => 'concluida'])
        ->assertUnprocessable();

    $this->actingAs($this->recepcao)->patchJson("/api/v1/instituicao/marcacoes/{$id}/cancelar")
        ->assertUnprocessable()
        ->assertJsonValidationErrors('motivo');
    $this->actingAs($this->recepcao)->patchJson("/api/v1/instituicao/marcacoes/{$id}/cancelar", ['motivo' => 'Médico indisponível'])
        ->assertOk()
        ->assertJsonPath('data.motivo_cancelamento', 'Médico indisponível');
});

it('outra instituição não vê nem altera as marcações', function () {
    $id = $this->actingAs($this->c['utente'])->postJson('/api/v1/utente/marcacoes', pedidoMarcacao($this->c))->json('data.id');
    $alheio = staff(Instituicao::factory()->create());

    $this->actingAs($alheio)->getJson('/api/v1/instituicao/marcacoes')->assertJsonCount(0, 'data');
    $this->actingAs($alheio)->patchJson("/api/v1/instituicao/marcacoes/{$id}/confirmar")->assertNotFound();
});

it('avisa em tempo real a recepção e o utente', function () {
    Event::fake([MarcacaoActualizada::class]);

    $this->actingAs($this->c['utente'])->postJson('/api/v1/utente/marcacoes', pedidoMarcacao($this->c))->assertCreated();

    Event::assertDispatched(MarcacaoActualizada::class, function (MarcacaoActualizada $e) {
        $canais = array_map(fn ($c) => $c->name, $e->broadcastOn());

        return $e->accao === 'criada'
            && in_array('private-instituicao.'.$this->c['instituicao']->id, $canais, true)
            && in_array('private-utilizador.'.$this->c['utente']->id, $canais, true);
    });
});

it('autoriza o canal da instituição só aos seus membros activos', function () {
    $canal = app(InstituicaoChannel::class);
    $id = $this->c['instituicao']->id;

    expect($canal->join($this->recepcao, $id))->toBeTrue()
        ->and($canal->join($this->c['utente'], $id))->toBeFalse()
        ->and($canal->join(staff(Instituicao::factory()->create()), $id))->toBeFalse();

    $this->c['instituicao']->update(['estado' => 'suspensa']);
    expect($canal->join($this->recepcao, $id))->toBeFalse();
});

it('dispara o lembrete uma só vez para as consultas das próximas 24 horas', function () {
    Event::fake([LembreteConsultaDevido::class]);
    $this->actingAs($this->c['utente'])->postJson('/api/v1/utente/marcacoes', pedidoMarcacao($this->c))->assertCreated();

    $this->artisan('marcacoes:lembretes')->assertSuccessful(); // segunda 07:00: a consulta (terça 09:00) está a 26 h

    Carbon::setTestNow('2026-12-07 10:00');
    CarbonImmutable::setTestNow('2026-12-07 10:00');
    $this->artisan('marcacoes:lembretes')->assertSuccessful();
    $this->artisan('marcacoes:lembretes')->assertSuccessful();

    Event::assertDispatchedTimes(LembreteConsultaDevido::class, 1);
    expect(Marcacao::query()->sole()->lembrete_enviado_em)->not->toBeNull();
});
