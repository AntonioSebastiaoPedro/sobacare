<?php

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Modules\Identidade\Models\User;
use Modules\Instituicoes\Enums\PapelMembro;
use Modules\Instituicoes\Models\Instituicao;
use Modules\Marcacoes\Models\Marcacao;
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

it('avisa o paciente quando uma ausência do médico coincide com a consulta (sem a cancelar)', function () {
    Mail::fake();
    Log::spy();
    $afectada = $this->actingAs($this->c['utente'])->postJson('/api/v1/utente/marcacoes', pedidoMarcacao($this->c, '09:00'))->json('data.id');
    $this->actingAs($this->c['utente'])->postJson('/api/v1/utente/marcacoes', pedidoMarcacao($this->c, '11:00'))->assertCreated();

    $recepcao = staff($this->c['instituicao'], PapelMembro::Recepcionista);
    $this->actingAs($recepcao)->postJson('/api/v1/instituicao/agenda/bloqueios', [
        'medico_id' => $this->c['medico']->id, 'inicio' => '2026-12-08 08:00', 'fim' => '2026-12-08 10:00', 'motivo' => 'Formação',
    ])->assertCreated();

    Mail::assertSent(NotificacaoMail::class, 3); // 2 pedidos recebidos + 1 aviso de ausência (só a das 09:00)
    Mail::assertSent(NotificacaoMail::class, fn (NotificacaoMail $m) => $m->hasTo('paulo@exemplo.ao')
        && str_contains($m->mensagem->assunto, 'Alteração na sua consulta')
        && in_array('Código: '.Marcacao::query()->find($afectada)->codigo.'.', $m->mensagem->linhas, true));
    Log::shouldHaveReceived('info')->withArgs(fn ($msg) => str_starts_with($msg, '[whatsapp]') && str_contains($msg, 'não estará disponível'))->once();

    expect(Notificacao::query()->where('tipo', 'medico_ausente')->pluck('referencia_id')->unique()->values()->all())->toBe([$afectada])
        ->and(Marcacao::query()->find($afectada)->estado->value)->toBe('pendente');
});

it('avisa os super-admins activos de um novo pedido de adesão', function () {
    Mail::fake();
    $equipa = User::factory()->superAdmin()->create(['email' => 'ops@sobacare.ao']);
    User::factory()->superAdmin()->create(['email' => 'antigo@sobacare.ao', 'activo' => false]);

    $this->withHeaders(spa())->postJson('/api/v1/instituicoes/adesao', [
        'nome' => 'Clínica Girassol', 'tipo' => 'clinica', 'email' => 'geral@girassol.ao', 'telefone' => '+244 222 123 456',
        'provincia' => 'Luanda', 'municipio' => 'Maianga', 'endereco' => 'Rua da Missão, 10', 'plano' => 'start',
        'modo_conectividade' => 'standalone', 'responsavel_nome' => 'Amélia Caxala', 'responsavel_email' => 'amelia@girassol.ao',
        'password' => 'segredo123', 'password_confirmation' => 'segredo123', 'aceita_termos' => true,
    ])->assertCreated();

    Mail::assertSent(NotificacaoMail::class, fn (NotificacaoMail $m) => $m->hasTo($equipa->email)
        && $m->mensagem->assunto === 'Novo pedido de adesão: Clínica Girassol'
        && in_array('Responsável: Amélia Caxala (amelia@girassol.ao).', $m->mensagem->linhas, true));
    Mail::assertNotSent(NotificacaoMail::class, fn (NotificacaoMail $m) => $m->hasTo('antigo@sobacare.ao') || $m->hasTo('amelia@girassol.ao'));
});

it('avisa os administradores da instituição da aprovação, suspensão (com motivo) e reactivação', function () {
    Mail::fake();
    $admin = User::factory()->superAdmin()->create();
    $instituicao = Instituicao::factory()->pendente()->create(['nome' => 'Clínica Girassol']);
    $responsavel = staff($instituicao);
    $recepcao = staff($instituicao, PapelMembro::Recepcionista);

    $this->actingAs($admin)->patchJson("/api/v1/admin/instituicoes/{$instituicao->id}/estado", ['estado' => 'activa'])->assertOk();
    $this->actingAs($admin)->patchJson("/api/v1/admin/instituicoes/{$instituicao->id}/estado", ['estado' => 'suspensa', 'motivo' => 'Documentação em falta'])->assertOk();
    $this->actingAs($admin)->patchJson("/api/v1/admin/instituicoes/{$instituicao->id}/estado", ['estado' => 'activa'])->assertOk();

    $assuntos = [];
    Mail::assertSent(NotificacaoMail::class, function (NotificacaoMail $m) use ($responsavel, &$assuntos) {
        if ($m->hasTo($responsavel->email)) {
            $assuntos[] = $m->mensagem->assunto;
        }

        return true;
    });
    expect($assuntos)->toBe(['Clínica Girassol foi aprovada na SobaCare', 'Acesso de Clínica Girassol suspenso', 'Clínica Girassol foi reactivada']);
    Mail::assertSent(NotificacaoMail::class, fn (NotificacaoMail $m) => in_array('Motivo: Documentação em falta.', $m->mensagem->linhas, true));
    Mail::assertNotSent(NotificacaoMail::class, fn (NotificacaoMail $m) => $m->hasTo($recepcao->email));
    expect(Notificacao::query()->where('referencia_id', $instituicao->id)->pluck('tipo')->all())
        ->toBe(['instituicao_activa', 'instituicao_suspensa', 'instituicao_activa']);
});

it('avisa a rejeição do pedido de adesão', function () {
    Mail::fake();
    $admin = User::factory()->superAdmin()->create();
    $instituicao = Instituicao::factory()->pendente()->create(['nome' => 'Clínica Girassol']);
    $responsavel = staff($instituicao);

    $this->actingAs($admin)->patchJson("/api/v1/admin/instituicoes/{$instituicao->id}/estado", ['estado' => 'rejeitada', 'motivo' => 'NIF inválido'])->assertOk();

    Mail::assertSent(NotificacaoMail::class, fn (NotificacaoMail $m) => $m->hasTo($responsavel->email)
        && $m->mensagem->assunto === 'Pedido de adesão de Clínica Girassol não aprovado'
        && in_array('Motivo: NIF inválido.', $m->mensagem->linhas, true));
});
