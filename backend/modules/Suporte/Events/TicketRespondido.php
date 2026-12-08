<?php

namespace Modules\Suporte\Events;

use Illuminate\Foundation\Events\Dispatchable;

/** A equipa SobaCare respondeu a um ticket (o autor é avisado). */
class TicketRespondido
{
    use Dispatchable;

    public function __construct(
        public readonly string $ticketId,
        public readonly string $codigo,
        public readonly string $assunto,
        public readonly string $autorId,
        public readonly string $resposta,
    ) {}
}
