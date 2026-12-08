<?php

namespace Modules\Identidade\Enums;

enum Papel: string
{
    case Utente = 'utente';
    case Staff = 'staff';
    case SuperAdmin = 'super_admin';

    public function label(): string
    {
        return match ($this) {
            self::Utente => 'Utente',
            self::Staff => 'Equipa da instituição',
            self::SuperAdmin => 'Super-administrador',
        };
    }
}
