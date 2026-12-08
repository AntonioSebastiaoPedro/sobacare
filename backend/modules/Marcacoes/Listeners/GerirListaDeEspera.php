<?php

namespace Modules\Marcacoes\Listeners;

use Illuminate\Contracts\Queue\ShouldQueue;
use Modules\Marcacoes\Events\MarcacaoCancelada;
use Modules\Marcacoes\Events\MarcacaoCriada;
use Modules\Marcacoes\Services\ListaEsperaService;

/** Cancelamento: avisa a lista de espera. Nova marcação: tira o paciente da lista desse médico. */
class GerirListaDeEspera implements ShouldQueue
{
    public int $tries = 3;

    /** Só depois do commit: a vaga só está livre quando o cancelamento estiver gravado. */
    public bool $afterCommit = true;

    public function __construct(private readonly ListaEsperaService $lista) {}

    public function handle(MarcacaoCancelada|MarcacaoCriada $evento): void
    {
        if ($evento instanceof MarcacaoCriada) {
            $this->lista->retirarAoMarcar($evento->marcacao);

            return;
        }

        $this->lista->avisarVaga($evento->marcacao);
    }
}
