<?php

namespace Modules\Agenda\Events;

use Illuminate\Foundation\Events\Dispatchable;

/** A instituição passou a estar fechada num dia (encerramento ou feriado em que deixou de abrir). */
class EncerramentoRegistado
{
    use Dispatchable;

    public function __construct(
        public readonly string $instituicaoId,
        /** Y-m-d */
        public readonly string $data,
        public readonly ?string $motivo,
    ) {}
}
