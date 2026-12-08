<?php

namespace Modules\Instituicoes\Enums;

enum TipoInstituicao: string
{
    case Consultorio = 'consultorio';
    case Clinica = 'clinica';
    case CentroMedico = 'centro_medico';
    case Hospital = 'hospital';

    public function label(): string
    {
        return match ($this) {
            self::Consultorio => 'Consultório',
            self::Clinica => 'Clínica',
            self::CentroMedico => 'Centro médico',
            self::Hospital => 'Hospital',
        };
    }
}
