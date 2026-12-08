<?php

namespace Modules\Marcacoes\Contracts;

use Carbon\CarbonImmutable;
use Modules\Marcacoes\Contracts\DTOs\EstatisticasMarcacoes;
use Modules\Marcacoes\Contracts\DTOs\MarcacaoSummary;

/** API pública do módulo Marcacoes (relatórios, histórico, exportação de dados pessoais). */
interface MarcacaoDirectory
{
    public function find(string $marcacaoId): ?MarcacaoSummary;

    /**
     * Consultas activas (pendentes ou confirmadas), ainda por começar, do médico que tocam o intervalo
     * (ex.: as afectadas por uma ausência).
     *
     * @return list<MarcacaoSummary>
     */
    public function activasDoMedicoEntre(string $medicoId, CarbonImmutable $de, CarbonImmutable $ate): array;

    /**
     * O mesmo, para todos os médicos da instituição (ex.: as afectadas por um encerramento).
     *
     * @return list<MarcacaoSummary>
     */
    public function activasDaInstituicaoEntre(string $instituicaoId, CarbonImmutable $de, CarbonImmutable $ate): array;

    /**
     * @param  list<string>  $pacienteIds
     * @return list<MarcacaoSummary>
     */
    public function dosPacientes(array $pacienteIds): array;

    /**
     * Agregados do período, da rede ou de uma instituição: pela data da consulta ou, com
     * $porDataDaMarcacao, pela data em que foi marcada (KPI "consultas marcadas por mês").
     */
    public function estatisticas(CarbonImmutable $de, CarbonImmutable $ate, ?string $instituicaoId = null, bool $porDataDaMarcacao = false): EstatisticasMarcacoes;

    /**
     * Marcações do período para exportação (no máximo 10 000).
     *
     * @return list<MarcacaoSummary>
     */
    public function paraExportacao(CarbonImmutable $de, CarbonImmutable $ate, ?string $instituicaoId = null): array;
}
