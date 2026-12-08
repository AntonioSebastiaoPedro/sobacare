<?php

namespace Modules\Marcacoes\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Modules\Marcacoes\Contracts\DTOs\MarcacaoSummary;

/** A consulta realizou-se (ou o paciente faltou: ver $marcacao->estado). */
class MarcacaoConcluida
{
    use Dispatchable;

    public function __construct(public readonly MarcacaoSummary $marcacao) {}
}
