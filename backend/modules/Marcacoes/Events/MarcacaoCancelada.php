<?php

namespace Modules\Marcacoes\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Modules\Marcacoes\Contracts\DTOs\MarcacaoSummary;

/** Marcação cancelada pelo utente ou pela instituição. */
class MarcacaoCancelada
{
    use Dispatchable;

    public function __construct(public readonly MarcacaoSummary $marcacao) {}
}
