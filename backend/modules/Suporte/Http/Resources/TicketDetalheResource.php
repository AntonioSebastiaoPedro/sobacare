<?php

namespace Modules\Suporte\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Suporte\DTOs\TicketComAutores;
use Modules\Suporte\Models\MensagemTicket;

/**
 * @property TicketComAutores $resource
 */
class TicketDetalheResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $ticket = $this->resource->ticket;
        $autores = $this->resource->autores;
        $autor = $autores[$ticket->autor_id] ?? null;

        return [
            ...(new TicketResource($ticket))->toArray($request),
            'autor' => $autor ? ['id' => $autor->id, 'nome' => $autor->nome, 'email' => $autor->email, 'papel' => $autor->papel] : null,
            'mensagens' => $ticket->mensagens->map(fn (MensagemTicket $m) => [
                'id' => $m->id,
                'do_suporte' => $m->do_suporte,
                // Do lado do utente, quem responde é "Equipa SobaCare" (não o nome do funcionário).
                'autor' => $m->do_suporte ? 'Equipa SobaCare' : ($autores[$m->autor_id]->nome ?? '—'),
                'corpo' => $m->corpo,
                'em' => $m->created_at->toIso8601String(),
            ])->values(),
        ];
    }
}
