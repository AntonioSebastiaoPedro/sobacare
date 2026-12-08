<?php

namespace Modules\Relatorios\Services;

use Modules\CorpoClinico\Contracts\MedicoDirectory;
use Modules\Instituicoes\Contracts\InstituicaoDirectory;
use Modules\Marcacoes\Contracts\MarcacaoDirectory;
use Modules\Relatorios\DTOs\PeriodoRelatorio;
use Modules\Shared\Tenancy\TenantContext;

/** Relatório operacional da instituição do contexto. */
class RelatorioInstituicaoService
{
    public function __construct(
        private readonly MarcacaoDirectory $marcacoes,
        private readonly MedicoDirectory $medicos,
        private readonly InstituicaoDirectory $instituicoes,
        private readonly TenantContext $tenant,
    ) {}

    /** @return array<string, mixed> */
    public function resumo(PeriodoRelatorio $periodo): array
    {
        $instituicaoId = $this->tenant->requireInstituicaoId();
        $e = $this->marcacoes->estatisticas($periodo->de, $periodo->ate, $instituicaoId);
        $nomesMedicos = array_map(fn ($m) => $m->nome, $this->medicos->findMany(array_keys($e->porMedico)));
        $nomesEspecialidades = $this->medicos->nomesEspecialidades(array_keys($e->porEspecialidade));

        return [
            'periodo' => ['de' => $periodo->de->toDateString(), 'ate' => $periodo->ate->toDateString()],
            'total' => $e->total,
            'por_estado' => $e->porEstado,
            'por_canal' => $e->porCanal,
            'por_modalidade' => $e->porModalidade,
            'por_dia' => $e->porDia,
            'por_especialidade' => $this->ordenar($e->porEspecialidade, $nomesEspecialidades),
            'por_medico' => $this->ordenar($e->porMedico, $nomesMedicos),
            'taxa_cancelamento' => $e->taxaCancelamento,
            'horas_ate_confirmacao' => $e->horasMediasAteConfirmacao,
            'exportacao_disponivel' => ExportacaoService::planoPermiteExportar($this->instituicoes->find($instituicaoId)->plano ?? 'start'),
        ];
    }

    /**
     * @param  array<string, int>  $totais
     * @param  array<string, string>  $nomes
     * @return list<array{nome: string, total: int}>
     */
    private function ordenar(array $totais, array $nomes): array
    {
        arsort($totais);

        return array_map(fn (string $id) => ['nome' => $nomes[$id] ?? '—', 'total' => $totais[$id]], array_keys($totais));
    }
}
