<?php

namespace Modules\Agenda\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Agenda\Models\Bloqueio;

/**
 * @mixin Bloqueio
 */
class BloqueioResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'medico_id' => $this->medico_id,
            'inicio' => $this->inicio->toIso8601String(),
            'fim' => $this->fim->toIso8601String(),
            'motivo' => $this->motivo,
        ];
    }
}
