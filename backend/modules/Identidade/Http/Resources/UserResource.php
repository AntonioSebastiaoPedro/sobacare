<?php

namespace Modules\Identidade\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Identidade\Models\User;

/**
 * @mixin User
 */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nome' => $this->nome,
            'email' => $this->email,
            'telefone' => $this->telefone,
            'papel' => $this->papel->value,
            'activo' => $this->activo,
            'idioma' => $this->idioma,
            'preferencias_notificacao' => $this->preferencias_notificacao ?? [],
            'consentimento_em' => $this->consentimento_em?->toIso8601String(),
            'ultimo_acesso_em' => $this->ultimo_acesso_em?->toIso8601String(),
            'criado_em' => $this->created_at?->toIso8601String(),
        ];
    }
}
