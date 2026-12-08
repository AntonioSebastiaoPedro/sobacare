<?php

namespace Modules\Shared\DTOs;

/**
 * Base dos DTOs: classes readonly que transportam dados validados entre a camada HTTP e os Services.
 * As FormRequests criam-nos com toDto(); os Services nunca recebem o Request.
 */
abstract readonly class Dto
{
    /**
     * Propriedades públicas como array (para create/update nos repositórios).
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return get_object_vars($this);
    }

    /**
     * Só os campos que não são null (útil para actualizações parciais).
     *
     * @return array<string, mixed>
     */
    public function filled(): array
    {
        return array_filter($this->toArray(), fn ($value) => $value !== null);
    }
}
