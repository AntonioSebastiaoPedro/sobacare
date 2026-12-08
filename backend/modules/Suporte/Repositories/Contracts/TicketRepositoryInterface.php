<?php

namespace Modules\Suporte\Repositories\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Modules\Shared\Repositories\Contracts\RepositoryInterface;
use Modules\Suporte\DTOs\FiltroTicketsData;
use Modules\Suporte\Models\MensagemTicket;
use Modules\Suporte\Models\Ticket;

/**
 * @extends RepositoryInterface<Ticket>
 */
interface TicketRepositoryInterface extends RepositoryInterface
{
    /** @return LengthAwarePaginator<int, Ticket> */
    public function paginate(FiltroTicketsData $filtro): LengthAwarePaginator;

    public function comMensagens(string $id): ?Ticket;

    public function codigoExiste(string $codigo): bool;

    public function adicionarMensagem(Ticket $ticket, string $autorId, bool $doSuporte, string $corpo): MensagemTicket;

    /** @return array<string, int> estado => total */
    public function contagemPorEstado(): array;
}
