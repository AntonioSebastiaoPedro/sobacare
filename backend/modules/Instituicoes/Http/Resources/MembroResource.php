<?php

namespace Modules\Instituicoes\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Instituicoes\DTOs\MembroComUtilizador;

/**
 * @property MembroComUtilizador $resource
 */
class MembroResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $membro = $this->resource->membro;
        $user = $this->resource->utilizador;

        return [
            'id' => $membro->id,
            'user_id' => $membro->user_id,
            'nome' => $user?->nome,
            'email' => $user?->email,
            'telefone' => $user?->telefone,
            'papel' => $membro->papel->value,
            'papel_label' => $membro->papel->label(),
            'activo' => $membro->activo,
            'unidade' => $membro->unidade ? ['id' => $membro->unidade->id, 'nome' => $membro->unidade->nome] : null,
        ];
    }
}
