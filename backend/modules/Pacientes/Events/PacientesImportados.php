<?php

namespace Modules\Pacientes\Events;

use Illuminate\Foundation\Events\Dispatchable;

/** A instituição importou pacientes por CSV (auditado). */
class PacientesImportados
{
    use Dispatchable;

    public function __construct(
        public readonly string $instituicaoId,
        public readonly string $importadoPor,
        public readonly int $novas,
        public readonly int $ligadas,
    ) {}
}
