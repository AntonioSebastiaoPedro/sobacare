<?php

namespace Modules\Instituicoes\Events;

use Illuminate\Foundation\Events\Dispatchable;

/** Aprovação, rejeição, suspensão ou reactivação (auditado e notificado ao responsável). */
class InstituicaoEstadoAlterado
{
    use Dispatchable;

    public function __construct(public readonly string $instituicaoId, public readonly string $de, public readonly string $para, public readonly ?string $motivo, public readonly string $alteradoPor) {}
}
