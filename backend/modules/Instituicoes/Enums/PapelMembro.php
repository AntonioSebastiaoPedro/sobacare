<?php

namespace Modules\Instituicoes\Enums;

/** Papel de um utilizador (staff) dentro de uma instituição. */
enum PapelMembro: string
{
    case Admin = 'admin_instituicao';
    case Recepcionista = 'recepcionista';
    case Medico = 'medico';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrador',
            self::Recepcionista => 'Recepção',
            self::Medico => 'Médico',
        };
    }
}
