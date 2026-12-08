<?php

namespace Modules\Agenda\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Agenda\Contracts\DTOs\Vaga;

/**
 * @property Vaga $resource
 */
class VagaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'inicio' => $this->resource->inicio->toIso8601String(),
            'fim' => $this->resource->fim->toIso8601String(),
            'unidade_id' => $this->resource->unidadeId,
            'modalidades' => $this->resource->modalidades,
        ];
    }
}
