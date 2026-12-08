<?php

namespace Modules\Instituicoes\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Instituicoes\Models\Instituicao;

/**
 * O que os utentes vêem (sem NIF, plano nem estado).
 *
 * @mixin Instituicao
 */
class InstituicaoPublicaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nome' => $this->nome,
            'slug' => $this->slug,
            'tipo' => $this->tipo->value,
            'tipo_label' => $this->tipo->label(),
            'telefone' => $this->telefone,
            'email' => $this->email,
            'provincia' => $this->provincia,
            'municipio' => $this->municipio,
            'endereco' => $this->endereco,
            'descricao' => $this->descricao,
            'unidades' => UnidadeResource::collection($this->whenLoaded('unidades')),
        ];
    }
}
