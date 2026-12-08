<?php

namespace Modules\Suporte\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Suporte\Models\Ticket;

/**
 * Linha da lista de tickets.
 *
 * @mixin Ticket
 */
class TicketResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'codigo' => $this->codigo,
            'assunto' => $this->assunto,
            'categoria' => $this->categoria->value,
            'categoria_label' => $this->categoria->label(),
            'estado' => $this->estado->value,
            'origem' => $this->origem,
            'ultima_mensagem_em' => $this->ultima_mensagem_em?->toIso8601String(),
            'criado_em' => $this->created_at?->toIso8601String(),
        ];
    }
}
