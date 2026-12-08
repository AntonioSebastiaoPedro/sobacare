<?php

namespace Modules\Marcacoes\Services;

use Carbon\CarbonImmutable;
use Modules\Instituicoes\Contracts\InstituicaoDirectory;
use Modules\Marcacoes\Models\Marcacao;
use Modules\Marcacoes\Repositories\Contracts\MarcacaoRepositoryInterface;

/**
 * Prazo de confirmação: uma marcação do portal que a instituição não confirmou a tempo fica confirmada sozinha
 * (o paciente nunca fica sem resposta). O limite está em PrazoConfirmacao.
 */
class ConfirmacaoAutomaticaService
{
    public function __construct(
        private readonly MarcacaoRepositoryInterface $marcacoes,
        private readonly InstituicaoDirectory $instituicoes,
        private readonly CicloMarcacaoService $ciclo,
    ) {}

    /** Confirma as pendentes cujo prazo acabou; devolve quantas. */
    public function confirmarExpiradas(): int
    {
        $pendentes = $this->marcacoes->pendentesPorComecar();
        $instituicoes = $this->instituicoes->findMany($pendentes->pluck('instituicao_id')->unique()->values()->all());
        $agora = CarbonImmutable::now();
        $confirmadas = 0;

        foreach ($pendentes as $marcacao) {
            /** @var Marcacao $marcacao */
            $prazo = $instituicoes[$marcacao->instituicao_id]->prazoConfirmacaoHoras ?? 24;
            if (PrazoConfirmacao::limite($marcacao, $prazo) <= $agora) {
                $this->ciclo->confirmar($marcacao);
                $confirmadas++;
            }
        }

        return $confirmadas;
    }
}
