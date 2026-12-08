<?php

namespace Modules\Agenda\Events;

use Illuminate\Foundation\Events\Dispatchable;

/** Foi registada uma ausência do médico (as consultas já marcadas nesse período ficam afectadas). */
class AusenciaRegistada
{
    use Dispatchable;

    public function __construct(
        public readonly string $bloqueioId,
        public readonly string $instituicaoId,
        public readonly string $medicoId,
        /** ISO 8601 */
        public readonly string $inicio,
        /** ISO 8601 */
        public readonly string $fim,
    ) {}
}
