<?php

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Modules\Identidade\Events\UtenteRegistado;
use Modules\Identidade\Models\User;

function dadosRegisto(array $override = []): array
{
    return array_merge([
        'nome' => 'Paulo Gaspar',
        'email' => 'Paulo@Exemplo.ao',
        'telefone' => '+244 923 451 882',
        'password' => 'segredo123',
        'password_confirmation' => 'segredo123',
        'bi' => '002931 4LA032',
        'aceita_termos' => true,
    ], $override);
}

it('regista um utente, guarda o consentimento e abre a sessão', function () {
    Event::fake([UtenteRegistado::class]);

    $this->withHeaders(spa())->postJson('/api/v1/auth/registo', dadosRegisto())
        ->assertCreated()
        ->assertJsonPath('data.email', 'paulo@exemplo.ao')
        ->assertJsonPath('data.papel', 'utente');

    $user = User::query()->where('email', 'paulo@exemplo.ao')->sole();
    expect($user->telefone)->toBe('+244923451882')
        ->and($user->consentimento_em)->not->toBeNull();
    $this->assertAuthenticatedAs($user);

    Event::assertDispatched(UtenteRegistado::class, fn ($e) => $e->userId === $user->id && $e->bi === '0029314LA032');
});

it('recusa o registo sem consentimento', function () {
    $this->withHeaders(spa())->postJson('/api/v1/auth/registo', dadosRegisto(['aceita_termos' => false]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('aceita_termos');
});

it('entra com credenciais válidas e devolve o utilizador', function () {
    $user = User::factory()->create(['email' => 'ana@exemplo.ao']);

    $this->withHeaders(spa())->postJson('/api/v1/auth/entrar', ['email' => 'ANA@exemplo.ao', 'password' => 'password'])
        ->assertOk()
        ->assertJsonPath('data.id', $user->id);

    $this->assertAuthenticatedAs($user);
});

it('recusa credenciais erradas e contas desactivadas', function () {
    User::factory()->create(['email' => 'ana@exemplo.ao']);
    User::factory()->inactivo()->create(['email' => 'off@exemplo.ao']);

    $this->withHeaders(spa())->postJson('/api/v1/auth/entrar', ['email' => 'ana@exemplo.ao', 'password' => 'errada'])
        ->assertUnprocessable()->assertJsonValidationErrors('email');
    $this->withHeaders(spa())->postJson('/api/v1/auth/entrar', ['email' => 'off@exemplo.ao', 'password' => 'password'])
        ->assertUnprocessable()->assertJsonValidationErrors('email');
    $this->assertGuest();
});

it('devolve 401 em português sem sessão', function () {
    $this->getJson('/api/v1/auth/eu')
        ->assertUnauthorized()
        ->assertJsonPath('message', 'A sua sessão terminou. Entre outra vez.');
});

it('envia o link de recuperação apontando para o Next', function () {
    Notification::fake();
    $user = User::factory()->create();

    $this->withHeaders(spa())->postJson('/api/v1/auth/recuperar-senha', ['email' => $user->email])->assertOk();

    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user) {
        $url = $notification->toMail($user)->actionUrl;

        return str_starts_with($url, config('sobacare.frontend_url').'/redefinir-senha?token=');
    });
});

it('o utente não acede ao portal admin', function () {
    $this->actingAs(User::factory()->create())
        ->getJson('/api/v1/admin/utilizadores')
        ->assertForbidden();
});

it('o super-admin lista e desactiva contas', function () {
    $admin = User::factory()->superAdmin()->create();
    $alvo = User::factory()->create(['nome' => 'Moisés Kiala']);

    $this->actingAs($admin)->getJson('/api/v1/admin/utilizadores?pesquisa=kiala')
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->actingAs($admin)->patchJson("/api/v1/admin/utilizadores/{$alvo->id}/estado", ['activo' => false])
        ->assertOk()
        ->assertJsonPath('data.activo', false);

    $this->actingAs($admin)->patchJson("/api/v1/admin/utilizadores/{$admin->id}/estado", ['activo' => false])
        ->assertUnprocessable();
});

it('a conta desactivada perde o acesso', function () {
    $this->actingAs(User::factory()->inactivo()->create())
        ->getJson('/api/v1/auth/eu')
        ->assertForbidden();
});
