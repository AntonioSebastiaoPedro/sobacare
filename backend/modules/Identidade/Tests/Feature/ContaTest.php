<?php

use Modules\Identidade\Models\User;

it('actualiza o perfil e as preferências de notificação', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->putJson('/api/v1/conta/perfil', [
        'nome' => 'Paulo D. Gaspar', 'email' => 'novo@exemplo.ao', 'telefone' => '+244 923 000 111',
    ])->assertOk()->assertJsonPath('data.telefone', '+244923000111');

    $this->actingAs($user)->putJson('/api/v1/conta/notificacoes', ['sms' => false])
        ->assertOk()
        ->assertJsonPath('data.preferencias_notificacao.sms', false)
        ->assertJsonPath('data.preferencias_notificacao.whatsapp', true);
});

it('só altera a senha com a senha actual correcta', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->putJson('/api/v1/conta/senha', [
        'senha_actual' => 'errada', 'password' => 'nova12345', 'password_confirmation' => 'nova12345',
    ])->assertUnprocessable()->assertJsonValidationErrors('senha_actual');

    $this->actingAs($user)->putJson('/api/v1/conta/senha', [
        'senha_actual' => 'password', 'password' => 'nova12345', 'password_confirmation' => 'nova12345',
    ])->assertNoContent();
});

it('exporta os dados pessoais', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->getJson('/api/v1/conta/exportar')
        ->assertOk()
        ->assertJsonPath('conta.email', $user->email);
});
