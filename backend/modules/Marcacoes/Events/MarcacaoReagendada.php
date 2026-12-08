<?php

namespace Modules\Marcacoes\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Modules\Marcacoes\Contracts\DTOs\MarcacaoSummary;

/** A marcação passou para outro horário ($marcacao é a nova; a anterior fica cancelada). */
class MarcacaoReagendada
{
    use Dispatchable;

    public function __construct(public readonly MarcacaoSummary $marcacao, public readonly string $inicioAnterior) {}
}
