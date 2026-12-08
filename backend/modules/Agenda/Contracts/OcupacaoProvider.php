<?php

namespace Modules\Agenda\Contracts;

use Carbon\CarbonImmutable;
use Modules\Agenda\Contracts\DTOs\Intervalo;

/**
 * Horários já ocupados de um médico (consultas marcadas). A Agenda define o contrato e o módulo
 * Marcacoes implementa-o (inversão de dependência: a Agenda não conhece as marcações).
 */
interface OcupacaoProvider
{
    /** @return list<Intervalo> */
    public function ocupados(string $medicoId, CarbonImmutable $de, CarbonImmutable $ate): array;
}
