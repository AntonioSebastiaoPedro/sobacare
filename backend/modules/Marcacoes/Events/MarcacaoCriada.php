<?php

namespace Modules\Marcacoes\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Modules\Marcacoes\Contracts\DTOs\MarcacaoSummary;

/** Nova marcação (pelo portal do utente ou pela recepção). */
class MarcacaoCriada
{
    use Dispatchable;

    public function __construct(public readonly MarcacaoSummary $marcacao) {}
}
