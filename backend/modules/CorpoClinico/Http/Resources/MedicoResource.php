<?php

namespace Modules\CorpoClinico\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\CorpoClinico\Models\Medico;

/**
 * Médico no portal da instituição.
 *
 * @mixin Medico
 */
class MedicoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nome' => $this->nome,
            'numero_ordem' => $this->numero_ordem,
            'vinculo' => $this->vinculo->value,
            'vinculo_label' => $this->vinculo->label(),
            'email' => $this->email,
            'telefone' => $this->telefone,
            'unidade_id' => $this->unidade_id,
            'apresentacao' => $this->apresentacao,
            'aceita_teleconsulta' => $this->aceita_teleconsulta,
            'activo' => $this->activo,
            'tem_acesso' => $this->user_id !== null,
            'especialidades' => EspecialidadeResource::collection($this->whenLoaded('especialidades')),
        ];
    }
}
