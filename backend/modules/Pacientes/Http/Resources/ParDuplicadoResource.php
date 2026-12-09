<?php

namespace Modules\Pacientes\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Pacientes\DTOs\ParDuplicado;

/**
 * @property ParDuplicado $resource
 */
class ParDuplicadoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'motivo' => $this->resource->motivo,
            'a' => (new PacienteResource($this->resource->a))->toArray($request),
            'b' => (new PacienteResource($this->resource->b))->toArray($request),
        ];
    }
}
