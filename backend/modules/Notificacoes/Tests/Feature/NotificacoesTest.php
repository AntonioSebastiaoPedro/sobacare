<?php

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Modules\Notificacoes\Mail\NotificacaoMail;
use Modules\Notificacoes\Models\Notificacao;

beforeEach(function () {
    $this->c = cenarioConsulta();
});

it('envia o pedido recebido por WhatsApp e e-mail e regista os envios', function () {
    Mail::fake();
    Log::spy();

    $this->actingAs($this->c['utente'])->postJson('/api/v1/utente/marcacoes', pedidoMarcacao($this->c))->assertCreated();

    Mail::assertSent(NotificacaoMail::class, fn (NotificacaoMail $m) => $m->hasTo('paulo@exemplo.ao')
        && str_contains($m->mensagem->assunto, 'Pedido de consulta recebido'));
    Log::shouldHaveReceived('info')->withArgs(fn ($msg) => str_starts_with($msg, '[whatsapp] para +244923451882'))->once();

    expect(Notificacao::query()->pluck('canal')->sort()->values()->all())->toBe(['email', 'whatsapp'])
        ->and(Notificacao::query()->where('estado', 'enviada')->count())->toBe(2);
});

it('respeita as preferências: SMS como reserva quando o WhatsApp está desligado', function () {
    Mail::fake();
    $this->c['utente']->update(['preferencias_notificacao' => ['whatsapp' => false, 'sms' => true, 'email' => false]]);

    $this->actingAs($this->c['utente'])->postJson('/api/v1/utente/marcacoes', pedidoMarcacao($this->c))->assertCreated();

    Mail::assertNothingSent();
    expect(Notificacao::query()->pluck('canal')->all())->toBe(['sms']);
});

it('notifica cancelamentos e reagendamentos sem mensagens duplicadas', function () {
    Mail::fake();
    $id = $this->actingAs($this->c['utente'])->postJson('/api/v1/utente/marcacoes', pedidoMarcacao($this->c))->json('data.id');
    $this->actingAs($this->c['utente'])->patchJson("/api/v1/utente/marcacoes/{$id}/reagendar", ['inicio' => '2026-12-08T11:00:00+01:00'])->assertOk();

    Mail::assertSent(NotificacaoMail::class, fn (NotificacaoMail $m) => str_contains($m->mensagem->assunto, 'reagendada'));
    Mail::assertNotSent(NotificacaoMail::class, fn (NotificacaoMail $m) => str_contains($m->mensagem->assunto, 'cancelada'));
});
