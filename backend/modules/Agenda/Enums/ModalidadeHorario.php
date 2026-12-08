<?php

namespace Modules\Agenda\Enums;

enum ModalidadeHorario: string
{
    case Presencial = 'presencial';
    case Teleconsulta = 'teleconsulta';
    case Ambas = 'ambas';

    /** @return list<string> modalidades de consulta que este horário permite */
    public function modalidades(): array
    {
        return match ($this) {
            self::Presencial => ['presencial'],
            self::Teleconsulta => ['teleconsulta'],
            self::Ambas => ['presencial', 'teleconsulta'],
        };
    }

    public function permite(string $modalidade): bool
    {
        return in_array($modalidade, $this->modalidades(), true);
    }
}
