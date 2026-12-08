<?php

namespace Modules\Identidade\Events;

use Illuminate\Foundation\Events\Dispatchable;

/** Entrada com sucesso (auditoria e actividade). */
class SessaoIniciada
{
    use Dispatchable;

    public function __construct(
        public readonly string $userId,
        public readonly string $papel,
    ) {}
}
