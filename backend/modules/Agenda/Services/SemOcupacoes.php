<?php

namespace Modules\Agenda\Services;

use Carbon\CarbonImmutable;
use Modules\Agenda\Contracts\OcupacaoProvider;

/** Implementação por omissão enquanto nenhum módulo regista as ocupações (substituída por Marcacoes). */
class SemOcupacoes implements OcupacaoProvider
{
    public function ocupados(string $medicoId, CarbonImmutable $de, CarbonImmutable $ate): array
    {
        return [];
    }
}
