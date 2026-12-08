<?php

namespace Modules\Identidade\Events;

use Illuminate\Foundation\Events\Dispatchable;

/** Um super-admin activou ou desactivou uma conta (auditado). */
class EstadoContaAlterado
{
    use Dispatchable;

    public function __construct(
        public readonly string $userId,
        public readonly bool $activo,
        public readonly string $alteradoPor,
    ) {}
}
