<?php

namespace Modules\Marcacoes\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Modules\Marcacoes\Contracts\DTOs\MarcacaoSummary;

/** A instituição confirmou a marcação. */
class MarcacaoConfirmada
{
    use Dispatchable;

    public function __construct(public readonly MarcacaoSummary $marcacao) {}
}
