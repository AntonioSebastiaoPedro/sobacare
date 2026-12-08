<?php

use Modules\Identidade\Models\User;
use Modules\Instituicoes\Enums\PapelMembro;
use Modules\Instituicoes\Models\Instituicao;
use Modules\Marcacoes\Models\Marcacao;

beforeEach(function () {
    $this->c = cenarioConsulta();
    $this->admin = staff($this->c['instituicao']);
    $this->root = User::factory()->superAdmin()->create();
    Instituicao::factory()->pendente()->create();

    // Três pedidos: um confirmado 6 h depois, um cancelado, um pendente.
    foreach (['09:00', '10:00', '11:00'] as $hora) {
        $this->actingAs($this->c['utente'])->postJson('/api/v1/utente/marcacoes', pedidoMarcacao($this->c, $hora))->assertCreated();
    }
    $marcacoes = Marcacao::query()->orderBy('inicio')->get();
    $marcacoes[0]->update(['estado' => 'confirmada', 'confirmada_em' => $marcacoes[0]->created_at->addHours(6)]);
    $marcacoes[1]->update(['estado' => 'cancelada']);
});

it('o dashboard global junta os números de todos os módulos', function () {
    $this->actingAs($this->root)->getJson('/api/v1/admin/dashboard')
        ->assertOk()
        ->assertJsonPath('data.cartoes.instituicoes_activas', 1)
        ->assertJsonPath('data.cartoes.instituicoes_pendentes', 1)
        ->assertJsonPath('data.cartoes.utentes', 1)
        ->assertJsonPath('data.cartoes.medicos_activos', 1)
        ->assertJsonPath('data.cartoes.consultas_30d', 3)
        ->assertJsonPath('data.kpis.taxa_cancelamento', 33.3)
        ->assertJsonPath('data.kpis.horas_ate_confirmacao', 6)
        ->assertJsonPath('data.top_instituicoes.0.consultas', 3)
        ->assertJsonCount(30, 'data.consultas_por_dia')
        ->assertJsonPath('data.alertas.0.tipo', 'aviso');
});

it('o relatório da instituição dá os KPIs e os totais por médico e especialidade', function () {
    $this->actingAs($this->admin)->getJson('/api/v1/instituicao/relatorios/resumo?de=2026-12-01&ate=2026-12-31')
        ->assertOk()
        ->assertJsonPath('data.total', 3)
        ->assertJsonPath('data.por_estado.cancelada', 1)
        ->assertJsonPath('data.por_medico.0.nome', 'Dr. Mateus Ndongala')
        ->assertJsonPath('data.por_especialidade.0', ['nome' => 'Cardiologia', 'total' => 3])
        ->assertJsonPath('data.exportacao_disponivel', true);
});

it('exporta CSV (ESSENTIAL) e recusa no plano START', function () {
    $resposta = $this->actingAs($this->admin)->get('/api/v1/instituicao/relatorios/consultas.csv?de=2026-12-01&ate=2026-12-31', spa())
        ->assertOk()
        ->assertHeader('content-type', 'text/csv; charset=UTF-8');
    $linhas = array_filter(explode("\n", $resposta->getContent()));
    expect($linhas)->toHaveCount(4)
        ->and($linhas[0])->toStartWith("\u{FEFF}Código;Data;Hora")
        ->and($linhas[1])->toContain('Paulo Gaspar');

    $this->c['instituicao']->update(['plano' => 'start']);
    $this->actingAs($this->admin)->getJson('/api/v1/instituicao/relatorios/consultas.csv')
        ->assertForbidden()
        ->assertJsonPath('code', 'PLANO_SEM_EXPORTACAO');
});

it('a exportação da rede não leva nomes de pacientes', function () {
    $csv = $this->actingAs($this->root)->get('/api/v1/admin/relatorios/consultas.csv?de=2026-12-01&ate=2026-12-31', spa())->assertOk()->getContent();

    expect($csv)->not->toContain('Paulo Gaspar')->toContain($this->c['paciente']->processo);
});

it('a recepção não vê os relatórios', function () {
    $this->actingAs(staff($this->c['instituicao'], PapelMembro::Recepcionista))
        ->getJson('/api/v1/instituicao/relatorios/resumo')->assertForbidden();
});

it('ignora confirmações incoerentes (anteriores ao pedido) no tempo médio até confirmação', function () {
    $marcacao = Marcacao::query()->orderBy('inicio')->first();
    $marcacao->update(['confirmada_em' => $marcacao->created_at->subDays(30)]);

    $this->actingAs($this->root)->getJson('/api/v1/admin/dashboard')->assertJsonPath('data.kpis.horas_ate_confirmacao', null);
});
