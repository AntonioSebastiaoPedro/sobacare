<?php

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;
use Modules\Identidade\Models\User;
use Modules\Instituicoes\Contracts\InstituicaoDirectory;
use Modules\Instituicoes\Enums\PapelMembro;
use Modules\Instituicoes\Models\Instituicao;
use Modules\Instituicoes\Models\Membro;
use Modules\Instituicoes\Models\Unidade;

/** Cria um membro da equipa (staff) de uma instituição. */
function staff(Instituicao $instituicao, PapelMembro $papel = PapelMembro::Admin): User
{
    $user = User::factory()->staff()->create();
    Membro::query()->create(['instituicao_id' => $instituicao->id, 'user_id' => $user->id, 'papel' => $papel]);

    return $user;
}

function dadosAdesao(array $override = []): array
{
    return array_merge([
        'nome' => 'Clínica Girassol',
        'tipo' => 'clinica',
        'email' => 'geral@girassol.ao',
        'telefone' => '+244 222 123 456',
        'provincia' => 'Luanda',
        'municipio' => 'Maianga',
        'endereco' => 'Rua da Missão, 10',
        'plano' => 'start',
        'modo_conectividade' => 'standalone',
        'responsavel_nome' => 'Amélia Caxala',
        'responsavel_email' => 'amelia@girassol.ao',
        'password' => 'segredo123',
        'password_confirmation' => 'segredo123',
        'aceita_termos' => true,
    ], $override);
}

it('recebe um pedido de adesão: instituição pendente, sede e administrador', function () {
    $this->withHeaders(spa())->postJson('/api/v1/instituicoes/adesao', dadosAdesao())
        ->assertCreated()
        ->assertJsonPath('data.estado', 'pendente')
        ->assertJsonPath('data.slug', 'clinica-girassol');

    $instituicao = Instituicao::query()->sole();
    $admin = User::query()->where('email', 'amelia@girassol.ao')->sole();

    expect($admin->papel->value)->toBe('staff')
        ->and(Unidade::query()->where('instituicao_id', $instituicao->id)->where('principal', true)->count())->toBe(1)
        ->and(Membro::query()->where('user_id', $admin->id)->sole()->papel)->toBe(PapelMembro::Admin);

    // Enquanto pendente, o portal da instituição está fechado.
    $this->actingAs($admin)->getJson('/api/v1/instituicao/perfil')
        ->assertForbidden()
        ->assertJsonPath('code', 'INSTITUICAO_PENDENTE');
});

it('só aceita os planos de lançamento na adesão pública', function () {
    $this->withHeaders(spa())->postJson('/api/v1/instituicoes/adesao', dadosAdesao(['plano' => 'enterprise', 'modo_conectividade' => 'api']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('plano');
});

it('o super-admin aprova, suspende (com motivo) e respeita as transições', function () {
    $admin = User::factory()->superAdmin()->create();
    $instituicao = Instituicao::factory()->pendente()->create();

    $this->actingAs($admin)->patchJson("/api/v1/admin/instituicoes/{$instituicao->id}/estado", ['estado' => 'suspensa', 'motivo' => 'x'])
        ->assertUnprocessable();

    $this->actingAs($admin)->patchJson("/api/v1/admin/instituicoes/{$instituicao->id}/estado", ['estado' => 'activa'])
        ->assertOk()
        ->assertJsonPath('data.estado', 'activa');
    expect($instituicao->refresh()->aprovada_por)->toBe($admin->id);

    $this->actingAs($admin)->patchJson("/api/v1/admin/instituicoes/{$instituicao->id}/estado", ['estado' => 'suspensa'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('motivo');

    $this->actingAs($admin)->getJson('/api/v1/admin/instituicoes/contagens')
        ->assertOk()
        ->assertJsonPath('data.activa', 1)
        ->assertJsonPath('data.todas', 1);
});

it('não permite Standalone nos planos PROFESSIONAL/ENTERPRISE', function () {
    $admin = User::factory()->superAdmin()->create();
    $instituicao = Instituicao::factory()->create();

    $this->actingAs($admin)->patchJson("/api/v1/admin/instituicoes/{$instituicao->id}/plano", ['plano' => 'enterprise', 'modo_conectividade' => 'standalone'])
        ->assertUnprocessable();
    $this->actingAs($admin)->patchJson("/api/v1/admin/instituicoes/{$instituicao->id}/plano", ['plano' => 'enterprise', 'modo_conectividade' => 'api'])
        ->assertOk()
        ->assertJsonPath('data.plano', 'enterprise');
});

it('isola os dados de cada instituição', function () {
    $a = Instituicao::factory()->create();
    $b = Instituicao::factory()->create();
    Unidade::factory()->create(['instituicao_id' => $a->id, 'nome' => 'Polo A', 'principal' => true]);
    $unidadeB = Unidade::factory()->create(['instituicao_id' => $b->id, 'nome' => 'Polo B', 'principal' => true]);
    $adminA = staff($a);

    $this->actingAs($adminA)->getJson('/api/v1/instituicao/unidades')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.nome', 'Polo A');

    $this->actingAs($adminA)->putJson("/api/v1/instituicao/unidades/{$unidadeB->id}", ['nome' => 'Invadida', 'provincia' => 'Luanda'])
        ->assertNotFound();
    expect($unidadeB->refresh()->nome)->toBe('Polo B');
});

it('pede a escolha da instituição a quem pertence a várias', function () {
    $a = Instituicao::factory()->create();
    $b = Instituicao::factory()->create();
    $user = staff($a);
    Membro::query()->create(['instituicao_id' => $b->id, 'user_id' => $user->id, 'papel' => PapelMembro::Recepcionista]);

    $this->actingAs($user)->getJson('/api/v1/instituicao/perfil')
        ->assertStatus(409)
        ->assertJsonPath('code', 'ESCOLHER_INSTITUICAO');

    $this->actingAs($user)->withHeader('X-Instituicao', $b->id)->getJson('/api/v1/instituicao/perfil')
        ->assertOk()
        ->assertJsonPath('data.id', $b->id);

    $this->actingAs($user)->getJson('/api/v1/minhas-instituicoes')
        ->assertOk()
        ->assertJsonCount(2, 'data');
});

it('só o administrador gere unidades e mantém uma única unidade principal', function () {
    $instituicao = Instituicao::factory()->create();
    $sede = Unidade::factory()->create(['instituicao_id' => $instituicao->id, 'principal' => true]);
    $recepcao = staff($instituicao, PapelMembro::Recepcionista);
    $admin = staff($instituicao);

    $this->actingAs($recepcao)->postJson('/api/v1/instituicao/unidades', ['nome' => 'Polo Sul', 'provincia' => 'Luanda'])
        ->assertForbidden();

    $this->actingAs($admin)->postJson('/api/v1/instituicao/unidades', ['nome' => 'Polo Sul', 'provincia' => 'Luanda', 'principal' => true])
        ->assertCreated()
        ->assertJsonPath('data.principal', true);

    expect($sede->refresh()->principal)->toBeFalse();

    $this->actingAs($admin)->deleteJson("/api/v1/instituicao/unidades/{$sede->id}")->assertNoContent();
});

it('adiciona membros à equipa e protege o último administrador', function () {
    Notification::fake();
    $instituicao = Instituicao::factory()->create();
    $admin = staff($instituicao);
    $utente = User::factory()->create(['email' => 'utente@exemplo.ao']);

    $this->actingAs($admin)->postJson('/api/v1/instituicao/equipa', ['nome' => 'Teresa Bento', 'email' => 'teresa@clinica.ao', 'papel' => 'recepcionista'])
        ->assertCreated()
        ->assertJsonPath('data.nome', 'Teresa Bento');
    Notification::assertSentTo(User::query()->where('email', 'teresa@clinica.ao')->sole(), ResetPassword::class);

    $this->actingAs($admin)->postJson('/api/v1/instituicao/equipa', ['nome' => 'Outro Nome', 'email' => $utente->email, 'papel' => 'recepcionista'])
        ->assertStatus(409)
        ->assertJsonPath('code', 'EMAIL_DE_UTENTE');

    $proprio = Membro::query()->where('user_id', $admin->id)->sole();
    $this->actingAs($admin)->putJson("/api/v1/instituicao/equipa/{$proprio->id}", ['papel' => 'recepcionista', 'activo' => true])
        ->assertUnprocessable();

    $this->actingAs($admin)->getJson('/api/v1/instituicao/equipa')
        ->assertOk()
        ->assertJsonCount(2, 'data');
});

it('a pesquisa pública só mostra instituições activas', function () {
    Instituicao::factory()->create(['nome' => 'Clínica Activa']);
    Instituicao::factory()->pendente()->create(['nome' => 'Clínica Pendente']);
    $suspensa = Instituicao::factory()->suspensa()->create();

    $this->getJson('/api/v1/instituicoes?pesquisa=clínica')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.nome', 'Clínica Activa')
        ->assertJsonMissingPath('data.0.plano');

    $this->getJson("/api/v1/instituicoes/{$suspensa->slug}")->assertNotFound();
});

it('expõe o contrato InstituicaoDirectory aos outros módulos', function () {
    $a = Instituicao::factory()->create();
    $b = Instituicao::factory()->create();
    $unidade = Unidade::factory()->create(['instituicao_id' => $a->id]);
    $directory = app(InstituicaoDirectory::class);

    expect($directory->unidadePertence($a->id, $unidade->id))->toBeTrue()
        ->and($directory->unidadePertence($b->id, $unidade->id))->toBeFalse()
        ->and($directory->find($a->id)?->nome)->toBe($a->nome)
        ->and($directory->isActiva($a->id))->toBeTrue();
});
