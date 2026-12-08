<?php

namespace Modules\Marcacoes\Events;

use Illuminate\Foundation\Events\Dispatchable;

/** Vagou um horário com um médico e esta pessoa está na lista de espera (quem marcar primeiro fica com ele). */
class VagaLibertadaParaEspera
{
    use Dispatchable;

    public function __construct(
        public readonly string $entradaId,
        public readonly string $contaUserId,
        public readonly string $pacienteId,
        public readonly string $pacienteNome,
        public readonly string $medicoId,
        public readonly string $medicoNome,
        public readonly string $especialidadeId,
        public readonly string $especialidadeNome,
        public readonly string $instituicaoNome,
        public readonly string $modalidade,
        /** ISO 8601 */
        public readonly string $inicio,
    ) {}
}
