<?php

namespace Modules\Agenda\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Agenda\DTOs\DiaCalendario;

/**
 * @property DiaCalendario $resource
 */
class DiaCalendarioResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'dia' => $this->resource->data,
            'feriado' => $this->resource->feriado,
            'excepcao' => $this->resource->excepcao,
            'motivo' => $this->resource->motivo,
            'fechado' => $this->resource->fechado,
        ];
    }
}
