<?php

namespace Modules\CorpoClinico\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\CorpoClinico\Models\EspecialidadeInstituicao;

/**
 * Especialidade oferecida pela instituição (cartões do ecrã Especialidades Médicas).
 *
 * @mixin EspecialidadeInstituicao
 */
class OfertaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'especialidade' => new EspecialidadeResource($this->especialidade),
            'gabinete' => $this->gabinete,
            'duracao_consulta_min' => $this->duracao_consulta_min,
            'preco' => $this->preco,
            'activa' => $this->activa,
            'medicos_activos' => (int) ($this->getAttribute('medicos_activos') ?? 0),
        ];
    }
}
