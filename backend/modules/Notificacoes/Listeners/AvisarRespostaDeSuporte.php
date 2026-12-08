<?php

namespace Modules\Notificacoes\Listeners;

use Illuminate\Contracts\Queue\ShouldQueue;
use Modules\Notificacoes\Services\NotificacaoService;
use Modules\Suporte\Events\TicketRespondido;

class AvisarRespostaDeSuporte implements ShouldQueue
{
    public int $tries = 3;

    public function __construct(private readonly NotificacaoService $notificacoes) {}

    public function handle(TicketRespondido $evento): void
    {
        $this->notificacoes->avisarRespostaDeSuporte($evento->autorId, $evento->ticketId, $evento->codigo, $evento->assunto, $evento->resposta);
    }
}
