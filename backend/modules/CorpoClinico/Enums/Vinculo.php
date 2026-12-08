<?php

namespace Modules\CorpoClinico\Enums;

enum Vinculo: string
{
    case Efectivo = 'efectivo';
    case Prestador = 'prestador';

    public function label(): string
    {
        return match ($this) {
            self::Efectivo => 'Efectivo',
            self::Prestador => 'Prestador',
        };
    }
}
