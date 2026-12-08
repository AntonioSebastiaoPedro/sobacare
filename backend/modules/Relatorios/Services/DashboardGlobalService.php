<?php

namespace Modules\Relatorios\Services;

use Carbon\CarbonImmutable;
use Modules\CorpoClinico\Contracts\MedicoDirectory;
use Modules\Identidade\Contracts\UserDirectory;
use Modules\Instituicoes\Contracts\InstituicaoDirectory;
use Modules\Marcacoes\Contracts\MarcacaoDirectory;

/** Visão executiva da rede (Dashboard Global do super-admin), composta pelos contratos de cada módulo. */
class DashboardGlobalService
{
    public function __construct(
        private readonly InstituicaoDirectory $instituicoes,
        private readonly UserDirectory $users,
        private readonly MedicoDirectory $medicos,
        private readonly MarcacaoDirectory $marcacoes,
    ) {}

    /** @return array<string, mixed> */
    public function resumo(): array
    {
        $inst = $this->instituicoes->estatisticasGlobais();
        $users = $this->users->estatisticasGlobais();
        $corpo = $this->medicos->estatisticasGlobais();
        $hoje = CarbonImmutable::today();
        // KPI "consultas marcadas" (secção 12): pela data em que a marcação foi feita.
        $consultas = $this->marcacoes->estatisticas($hoje->subDays(29), $hoje, porDataDaMarcacao: true);
        $anteriores = $this->marcacoes->estatisticas($hoje->subDays(59), $hoje->subDays(30), porDataDaMarcacao: true);

        $top = $consultas->porInstituicao;
        arsort($top);
        $top = array_slice($top, 0, 5, true);
        $nomes = $this->instituicoes->findMany(array_keys($top));

        return [
            'cartoes' => [
                'instituicoes_activas' => $inst['por_estado']['activa'] ?? 0,
                'instituicoes_pendentes' => $inst['por_estado']['pendente'] ?? 0,
                'instituicoes_novas_30d' => $inst['novas_30d'],
                'utentes' => $users['utentes'],
                'utentes_novos_30d' => $users['utentes_novos_30d'],
                'medicos_activos' => $corpo['medicos_activos'],
                'especialidades' => $corpo['especialidades_no_catalogo'],
                'consultas_30d' => $consultas->total,
                'consultas_30d_anteriores' => $anteriores->total,
            ],
            'kpis' => [
                'taxa_cancelamento' => $consultas->taxaCancelamento,
                'horas_ate_confirmacao' => $consultas->horasMediasAteConfirmacao,
                'teleconsultas' => $consultas->porModalidade['teleconsulta'] ?? 0,
                'pelo_portal' => $consultas->porCanal['portal_utente'] ?? 0,
            ],
            'consultas_por_dia' => $this->serieDiaria($consultas->porDia, $hoje->subDays(29), $hoje),
            'activas_por_plano' => $inst['activas_por_plano'],
            'activas_por_modo' => $inst['activas_por_modo'],
            'top_instituicoes' => array_map(fn (string $id) => [
                'id' => $id,
                'nome' => $nomes[$id]->nome ?? '—',
                'provincia' => $nomes[$id]->provincia ?? null,
                'plano' => $nomes[$id]->plano ?? null,
                'modo' => $nomes[$id]->modoConectividade ?? null,
                'consultas' => $top[$id],
            ], array_keys($top)),
            'alertas' => $this->alertas($inst['por_estado'], $consultas->taxaCancelamento, $consultas->horasMediasAteConfirmacao),
        ];
    }

    /**
     * @param  array<string, int>  $porDia
     * @return list<array{dia: string, total: int}>
     */
    private function serieDiaria(array $porDia, CarbonImmutable $de, CarbonImmutable $ate): array
    {
        $serie = [];
        for ($d = $de; $d <= $ate; $d = $d->addDay()) {
            $serie[] = ['dia' => $d->toDateString(), 'total' => $porDia[$d->toDateString()] ?? 0];
        }

        return $serie;
    }

    /**
     * @param  array<string, int>  $porEstado
     * @return list<array{tipo: string, titulo: string, texto: string}>
     */
    private function alertas(array $porEstado, float $taxaCancelamento, ?float $horasConfirmacao): array
    {
        $alertas = [];
        if (($pendentes = $porEstado['pendente'] ?? 0) > 0) {
            $alertas[] = ['tipo' => 'aviso', 'titulo' => "{$pendentes} adesão(ões) pendente(s)", 'texto' => 'Instituições a aguardar aprovação em Hospitais & Redes.'];
        }
        if (($suspensas = $porEstado['suspensa'] ?? 0) > 0) {
            $alertas[] = ['tipo' => 'critico', 'titulo' => "{$suspensas} instituição(ões) suspensa(s)", 'texto' => 'Sem marcações enquanto estiverem suspensas.'];
        }
        if ($taxaCancelamento > 15) {
            $alertas[] = ['tipo' => 'critico', 'titulo' => "Cancelamentos em {$taxaCancelamento}%", 'texto' => 'Acima da meta de 15% (secção 12 do modelo de negócio).'];
        }
        if ($horasConfirmacao !== null && $horasConfirmacao > 24) {
            $alertas[] = ['tipo' => 'aviso', 'titulo' => "Confirmação média em {$horasConfirmacao} h", 'texto' => 'Acima da meta de 24 horas: as instituições demoram a confirmar os pedidos.'];
        }
        if ($alertas === []) {
            $alertas[] = ['tipo' => 'ok', 'titulo' => 'Rede estável', 'texto' => 'Indicadores dentro das metas dos últimos 30 dias.'];
        }

        return $alertas;
    }
}
