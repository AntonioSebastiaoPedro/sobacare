<?php

namespace Modules\Suporte\DTOs;

use Modules\Identidade\Contracts\DTOs\UserSummary;
use Modules\Shared\DTOs\Dto;
use Modules\Suporte\Models\Ticket;

/** Ticket com os nomes de quem escreveu (contas do módulo Identidade). */
readonly class TicketComAutores extends Dto
{
    public function __construct(
        public Ticket $ticket,
        /** @var array<string, UserSummary> */
        public array $autores,
    ) {}
}
