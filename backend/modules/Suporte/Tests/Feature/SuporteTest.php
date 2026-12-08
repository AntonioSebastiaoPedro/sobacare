<?php

use Illuminate\Support\Facades\Mail;
use Modules\Identidade\Models\User;
use Modules\Notificacoes\Mail\NotificacaoMail;

beforeEach(function () {
    $this->utente = User::factory()->create(['nome' => 'Paulo Gaspar', 'email' => 'paulo@exemplo.ao']);
    $this->root = User::factory()->superAdmin()->create(['nome' => 'Joana Suporte']);
});

it('mostra as FAQs sem conta', function () {
    $this->getJson('/api/v1/suporte/faqs?publico=utente')->assertOk()->assertJsonPath('data.0.pergunta', 'Como marcar uma nova consulta?');
});

it('o utente abre um ticket, o suporte responde e o utente é avisado por e-mail', function () {
    Mail::fake();

    $id = $this->actingAs($this->utente)->postJson('/api/v1/suporte/tickets', [
        'assunto' => 'Erro na marcação de Cardiologia', 'categoria' => 'marcacao', 'mensagem' => 'Não consigo escolher o horário das 9h.',
    ])->assertCreated()
        ->assertJsonPath('data.estado', 'aberto')
        ->assertJsonPath('data.codigo', fn ($c) => str_starts_with($c, 'TKT-'))
        ->json('data.id');

    $this->actingAs($this->root)->getJson('/api/v1/admin/tickets/contagens')->assertJsonPath('data.aberto', 1);
    $this->actingAs($this->root)->postJson("/api/v1/admin/tickets/{$id}/mensagens", ['mensagem' => 'Já corrigimos. Tente outra vez.', 'estado' => 'resolvido'])
        ->assertOk()
        ->assertJsonPath('data.estado', 'resolvido')
        ->assertJsonPath('data.mensagens.1.autor', 'Equipa SobaCare');

    Mail::assertSent(NotificacaoMail::class, fn (NotificacaoMail $m) => $m->hasTo('paulo@exemplo.ao') && str_contains($m->mensagem->assunto, 'Resposta ao pedido de suporte'));

    // Responder reabre o ticket resolvido.
    $this->actingAs($this->utente)->postJson("/api/v1/suporte/tickets/{$id}/mensagens", ['mensagem' => 'Continua a falhar.'])
        ->assertOk()
        ->assertJsonPath('data.estado', 'aberto')
        ->assertJsonCount(3, 'data.mensagens');
});

it('cada pessoa só vê os seus tickets e um ticket fechado não aceita mensagens', function () {
    $id = $this->actingAs($this->utente)->postJson('/api/v1/suporte/tickets', ['assunto' => 'Dúvida sobre a conta', 'categoria' => 'conta', 'mensagem' => 'Como mudo o meu e-mail?'])->json('data.id');

    $this->actingAs(User::factory()->create())->getJson("/api/v1/suporte/tickets/{$id}")->assertNotFound();

    $this->actingAs($this->root)->patchJson("/api/v1/admin/tickets/{$id}/estado", ['estado' => 'fechado'])->assertOk();
    $this->actingAs($this->utente)->postJson("/api/v1/suporte/tickets/{$id}/mensagens", ['mensagem' => 'Olá?'])->assertStatus(409);
});
