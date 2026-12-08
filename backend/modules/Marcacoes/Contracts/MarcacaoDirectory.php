<?php

namespace Modules\Marcacoes\Contracts;

use Modules\Marcacoes\Contracts\DTOs\MarcacaoSummary;

/** API pública do módulo Marcacoes (relatórios, histórico, exportação de dados pessoais). */
interface MarcacaoDirectory
{
    public function find(string $marcacaoId): ?MarcacaoSummary;

    /**
     * @param  list<string>  $pacienteIds
     * @return list<MarcacaoSummary>
     */
    public function dosPacientes(array $pacienteIds): array;
}
