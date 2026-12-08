<?php

namespace Modules\Suporte\Repositories\Eloquent;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Modules\Shared\Repositories\Eloquent\BaseRepository;
use Modules\Suporte\DTOs\FiltroTicketsData;
use Modules\Suporte\Models\MensagemTicket;
use Modules\Suporte\Models\Ticket;
use Modules\Suporte\Repositories\Contracts\TicketRepositoryInterface;

/**
 * @extends BaseRepository<Ticket>
 */
class TicketRepository extends BaseRepository implements TicketRepositoryInterface
{
    protected function model(): string
    {
        return Ticket::class;
    }

    public function paginate(FiltroTicketsData $filtro): LengthAwarePaginator
    {
        return $this->query()
            ->when($filtro->autorId, fn (Builder $q, string $id) => $q->where('autor_id', $id))
            ->when($filtro->estado, fn (Builder $q, string $e) => $q->where('estado', $e))
            ->when($filtro->pesquisa, function (Builder $q, string $termo) {
                $like = '%'.mb_strtolower($termo).'%';
                $q->where(fn (Builder $w) => $w->whereRaw('lower(assunto) like ?', [$like])->orWhere('codigo', 'like', '%'.mb_strtoupper($termo).'%'));
            })
            ->orderByDesc('ultima_mensagem_em')
            ->paginate($this->perPage($filtro->perPage, 20));
    }

    public function comMensagens(string $id): ?Ticket
    {
        return $this->query()->with('mensagens')->find($id);
    }

    public function codigoExiste(string $codigo): bool
    {
        return $this->query()->where('codigo', $codigo)->exists();
    }

    public function adicionarMensagem(Ticket $ticket, string $autorId, bool $doSuporte, string $corpo): MensagemTicket
    {
        /** @var MensagemTicket */
        return $ticket->mensagens()->create(['autor_id' => $autorId, 'do_suporte' => $doSuporte, 'corpo' => $corpo, 'created_at' => now()]);
    }

    public function contagemPorEstado(): array
    {
        return $this->query()->selectRaw('estado, count(*) as total')->groupBy('estado')->pluck('total', 'estado')->map(fn ($n) => (int) $n)->all();
    }
}
