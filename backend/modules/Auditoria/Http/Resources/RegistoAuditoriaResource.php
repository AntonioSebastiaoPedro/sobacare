<?php

namespace Modules\Auditoria\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Auditoria\Models\RegistoAuditoria;

/**
 * @mixin RegistoAuditoria
 */
class RegistoAuditoriaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'accao' => $this->accao,
            'modulo' => $this->modulo,
            'actor' => $this->actor_id ? ['id' => $this->actor_id, 'nome' => $this->actor_nome] : null,
            'instituicao_id' => $this->instituicao_id,
            'alvo' => $this->alvo_id ? ['tipo' => $this->alvo_tipo, 'id' => $this->alvo_id] : null,
            'descricao' => $this->descricao,
            'dados' => $this->dados,
            'ip' => $this->ip,
            'em' => $this->created_at->toIso8601String(),
        ];
    }
}
