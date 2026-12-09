<?php

namespace Modules\Pacientes\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * Uma ficha duplicada foi fundida noutra: o que apontava para a origem (consultas, lista de espera) passa a
 * apontar para o destino. Disparado dentro da transacção da fusão: os ouvintes síncronos fazem parte dela.
 */
class FichasFundidas
{
    use Dispatchable;

    public function __construct(
        public readonly string $origemId,
        public readonly string $destinoId,
        public readonly string $instituicaoId,
        public readonly string $fundidoPor,
        public readonly string $processoOrigem,
        public readonly string $processoDestino,
    ) {}
}
