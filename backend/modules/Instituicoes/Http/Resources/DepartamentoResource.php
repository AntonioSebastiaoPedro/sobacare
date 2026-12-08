<?php

namespace Modules\Instituicoes\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Instituicoes\Models\Departamento;

/**
 * @mixin Departamento
 */
class DepartamentoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nome' => $this->nome,
            'categoria' => $this->categoria,
            'responsavel' => $this->responsavel,
            'descricao' => $this->descricao,
            'activo' => $this->activo,
            'unidade' => $this->whenLoaded('unidade', fn () => $this->unidade ? ['id' => $this->unidade->id, 'nome' => $this->unidade->nome] : null),
        ];
    }
}
