<?php

use Modules\Auditoria\Models\RegistoAuditoria;
use Modules\Identidade\Models\User;
use Modules\Instituicoes\Models\Instituicao;

it('regista a aprovação de uma instituição com o autor, o motivo e o IP', function () {
    $admin = User::factory()->superAdmin()->create(['nome' => 'Root Global']);
    $instituicao = Instituicao::factory()->create(['nome' => 'Clínica Girassol']);

    $this->actingAs($admin)->patchJson("/api/v1/admin/instituicoes/{$instituicao->id}/estado", ['estado' => 'suspensa', 'motivo' => 'Licença caducada'])->assertOk();

    $registo = RegistoAuditoria::query()->where('accao', 'instituicao.estado')->sole();
    expect($registo)
        ->actor_nome->toBe('Root Global')
        ->descricao->toContain('Clínica Girassol')
        ->ip->toBe('127.0.0.1')
        ->and($registo->dados['motivo'])->toBe('Licença caducada');
});

it('regista as entradas e as contas desactivadas, e só o super-admin consulta a trilha', function () {
    $admin = User::factory()->superAdmin()->create();
    $utente = User::factory()->create(['email' => 'ana@exemplo.ao']);

    $this->withHeaders(spa())->postJson('/api/v1/auth/entrar', ['email' => 'ana@exemplo.ao', 'password' => 'password'])->assertOk();
    $this->flushHeaders();
    $this->app['auth']->forgetGuards();

    $this->actingAs($admin)->patchJson("/api/v1/admin/utilizadores/{$utente->id}/estado", ['activo' => false])->assertOk();

    $this->actingAs($admin)->getJson('/api/v1/admin/auditoria?modulo=identidade')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.accao', 'conta.desactivada')
        ->assertJsonPath('data.1.accao', 'sessao.iniciada');

    $this->actingAs($utente->refresh()->forceFill(['activo' => true]))->getJson('/api/v1/admin/auditoria')->assertForbidden();
});

it('regista os cancelamentos de consultas', function () {
    $c = cenarioConsulta();
    $id = $this->actingAs($c['utente'])->postJson('/api/v1/utente/marcacoes', pedidoMarcacao($c))->json('data.id');
    $this->actingAs($c['utente'])->patchJson("/api/v1/utente/marcacoes/{$id}/cancelar", ['motivo' => 'Viagem'])->assertOk();

    expect(RegistoAuditoria::query()->where('accao', 'marcacao.cancelada')->sole())
        ->instituicao_id->toBe($c['instituicao']->id)
        ->actor_id->toBe($c['utente']->id);
});
