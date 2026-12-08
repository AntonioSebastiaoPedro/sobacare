<?php

use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Modules\Instituicoes\Enums\PapelMembro;
use Modules\Marcacoes\Events\MarcacaoConfirmada;
use Modules\Marcacoes\Events\MarcacaoCriada;
use Modules\Marcacoes\Models\Marcacao;

beforeEach(function () {
    $this->c = cenarioConsulta();
});

function irPara(string $quando): void
{
    CarbonImmutable::setTestNow(CarbonImmutable::parse($quando));
    Carbon::setTestNow(Carbon::parse($quando));
}

it('o administrador define a confirmação automática e o prazo; a recepção não pode', function () {
    $admin = staff($this->c['instituicao']);
    $recepcao = staff($this->c['instituicao'], PapelMembro::Recepcionista);

    $this->actingAs($recepcao)->putJson('/api/v1/instituicao/perfil/marcacoes', ['confirmacao_automatica' => true, 'prazo_confirmacao_horas' => 24])
        ->assertForbidden();
    $this->actingAs($admin)->putJson('/api/v1/instituicao/perfil/marcacoes', ['confirmacao_automatica' => false, 'prazo_confirmacao_horas' => 5])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('prazo_confirmacao_horas');

    $this->actingAs($admin)->putJson('/api/v1/instituicao/perfil/marcacoes', ['confirmacao_automatica' => true, 'prazo_confirmacao_horas' => 4])
        ->assertOk()
        ->assertJsonPath('data.confirmacao_automatica', true)
        ->assertJsonPath('data.prazo_confirmacao_horas', 4);
});

it('com confirmação automática, a marcação do portal fica logo confirmada', function () {
    Event::fake([MarcacaoCriada::class]);
    $this->c['instituicao']->update(['confirmacao_automatica' => true]);

    $this->actingAs($this->c['utente'])->postJson('/api/v1/utente/marcacoes', pedidoMarcacao($this->c))
        ->assertCreated()
        ->assertJsonPath('data.estado', 'confirmada')
        ->assertJsonPath('data.confirmar_ate', null);

    Event::assertDispatched(MarcacaoCriada::class, fn ($e) => $e->marcacao->estado === 'confirmada');
});

it('sem confirmação da instituição, a marcação fica confirmada sozinha no fim do prazo', function () {
    $this->c['instituicao']->update(['prazo_confirmacao_horas' => 4]);

    // Pedido na segunda às 07:00 para terça às 09:00: o prazo acaba segunda às 11:00.
    $this->actingAs($this->c['utente'])->postJson('/api/v1/utente/marcacoes', pedidoMarcacao($this->c))
        ->assertCreated()
        ->assertJsonPath('data.estado', 'pendente')
        ->assertJsonPath('data.confirmar_ate', '2026-12-07T11:00:00+01:00');
    $marcacao = Marcacao::query()->sole();

    irPara('2026-12-07 10:50');
    $this->artisan('marcacoes:confirmar-expiradas')->assertSuccessful();
    expect($marcacao->refresh()->estado->value)->toBe('pendente');

    Event::fake([MarcacaoConfirmada::class]);
    irPara('2026-12-07 11:00');
    $this->artisan('marcacoes:confirmar-expiradas')->expectsOutputToContain('1 marcação(ões)')->assertSuccessful();

    expect($marcacao->refresh()->estado->value)->toBe('confirmada');
    Event::assertDispatchedTimes(MarcacaoConfirmada::class, 1);
});

it('o prazo acaba sempre antes da consulta, mesmo que as horas definidas ainda não tenham passado', function () {
    $this->c['instituicao']->update(['prazo_confirmacao_horas' => 48]);

    // Terça às 09:00 menos o limite de alterações (2h): terça às 07:00, antes das 48h.
    $this->actingAs($this->c['utente'])->postJson('/api/v1/utente/marcacoes', pedidoMarcacao($this->c))
        ->assertJsonPath('data.confirmar_ate', '2026-12-08T07:00:00+01:00');

    irPara('2026-12-08 07:05');
    $this->artisan('marcacoes:confirmar-expiradas')->assertSuccessful();
    expect(Marcacao::query()->sole()->estado->value)->toBe('confirmada');
});
