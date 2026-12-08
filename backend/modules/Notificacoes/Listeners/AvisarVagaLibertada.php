<?php

namespace Modules\Notificacoes\Listeners;

use Illuminate\Contracts\Queue\ShouldQueue;
use Modules\Marcacoes\Events\VagaLibertadaParaEspera;
use Modules\Notificacoes\Services\NotificacaoService;

/** Lista de espera: avisa quem espera por um horário com o médico que vagou. */
class AvisarVagaLibertada implements ShouldQueue
{
    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [30, 120, 600];

    public function __construct(private readonly NotificacaoService $notificacoes) {}

    public function handle(VagaLibertadaParaEspera $evento): void
    {
        $this->notificacoes->avisarVagaLibertada($evento->contaUserId, [
            'entradaId' => $evento->entradaId,
            'pacienteId' => $evento->pacienteId,
            'pacienteNome' => $evento->pacienteNome,
            'medicoId' => $evento->medicoId,
            'medicoNome' => $evento->medicoNome,
            'especialidadeId' => $evento->especialidadeId,
            'especialidadeNome' => $evento->especialidadeNome,
            'instituicaoNome' => $evento->instituicaoNome,
            'modalidade' => $evento->modalidade,
            'inicio' => $evento->inicio,
        ]);
    }
}
