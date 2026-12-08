<?php

namespace Modules\Instituicoes\Enums;

/** Planos comerciais (secção 10 do modelo de negócio). */
enum Plano: string
{
    case Start = 'start';
    case Essential = 'essential';
    case Professional = 'professional';
    case Enterprise = 'enterprise';

    public function label(): string
    {
        return strtoupper($this->value);
    }

    /** O Modo Standalone só existe nos planos de entrada (START e ESSENTIAL). */
    public function permiteStandalone(): bool
    {
        return in_array($this, [self::Start, self::Essential], true);
    }
}
