<?php

namespace Modules\CorpoClinico\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\CorpoClinico\Models\Especialidade;

/**
 * @mixin Especialidade
 */
class EspecialidadeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nome' => $this->nome,
            'codigo' => $this->codigo,
            'descricao' => $this->descricao,
            'activa' => $this->activa,
        ];
    }
}
