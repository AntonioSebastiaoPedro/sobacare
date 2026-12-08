<?php

namespace Modules\Agenda\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Agenda\Models\Horario;

/**
 * @mixin Horario
 */
class HorarioResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'medico_id' => $this->medico_id,
            'unidade_id' => $this->unidade_id,
            'dia_semana' => $this->dia_semana,
            'hora_inicio' => substr($this->hora_inicio, 0, 5),
            'hora_fim' => substr($this->hora_fim, 0, 5),
            'duracao_slot_min' => $this->duracao_slot_min,
            'modalidade' => $this->modalidade->value,
            'valido_de' => $this->valido_de?->toDateString(),
            'valido_ate' => $this->valido_ate?->toDateString(),
            'activo' => $this->activo,
        ];
    }
}
