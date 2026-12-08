<?php

namespace Modules\Marcacoes\Listeners;

use Illuminate\Contracts\Events\Dispatcher;
use Modules\Marcacoes\Broadcasting\MarcacaoActualizada;
use Modules\Marcacoes\Events\MarcacaoCancelada;
use Modules\Marcacoes\Events\MarcacaoConcluida;
use Modules\Marcacoes\Events\MarcacaoConfirmada;
use Modules\Marcacoes\Events\MarcacaoCriada;
use Modules\Marcacoes\Events\MarcacaoReagendada;

/** Converte os eventos de domínio num aviso de tempo real (o domínio não conhece o broadcasting). */
class DifundirMarcacao
{
    public function __construct(private readonly Dispatcher $events) {}

    public function handle(MarcacaoCriada|MarcacaoConfirmada|MarcacaoCancelada|MarcacaoReagendada|MarcacaoConcluida $evento): void
    {
        $accao = match (true) {
            $evento instanceof MarcacaoCriada => 'criada',
            $evento instanceof MarcacaoConfirmada => 'confirmada',
            $evento instanceof MarcacaoCancelada => 'cancelada',
            $evento instanceof MarcacaoReagendada => 'reagendada',
            default => 'fechada',
        };

        $this->events->dispatch(new MarcacaoActualizada($evento->marcacao, $accao));
    }
}
