<?php

namespace Modules\Marcacoes\Enums;

enum EstadoMarcacao: string
{
    case Pendente = 'pendente';
    case Confirmada = 'confirmada';
    case Cancelada = 'cancelada';
    case Concluida = 'concluida';
    case Faltou = 'faltou';

    /** Ocupa o horário do médico. */
    public function activa(): bool
    {
        return in_array($this, [self::Pendente, self::Confirmada], true);
    }

    /** @return list<string> */
    public static function activas(): array
    {
        return [self::Pendente->value, self::Confirmada->value];
    }
}
