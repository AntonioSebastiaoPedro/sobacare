<?php

namespace Modules\Instituicoes\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Instituicoes\Models\Unidade;

/**
 * @mixin Unidade
 */
class UnidadeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nome' => $this->nome,
            'provincia' => $this->provincia,
            'municipio' => $this->municipio,
            'endereco' => $this->endereco,
            'telefone' => $this->telefone,
            'principal' => $this->principal,
            'activa' => $this->activa,
        ];
    }
}
