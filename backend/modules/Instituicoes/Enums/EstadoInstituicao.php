<?php

namespace Modules\Instituicoes\Enums;

enum EstadoInstituicao: string
{
    case Pendente = 'pendente';
    case Activa = 'activa';
    case Suspensa = 'suspensa';
    case Rejeitada = 'rejeitada';

    /** Transições permitidas a partir deste estado. */
    public function podePassarPara(self $novo): bool
    {
        return in_array($novo, match ($this) {
            self::Pendente => [self::Activa, self::Rejeitada],
            self::Activa => [self::Suspensa],
            self::Suspensa => [self::Activa],
            self::Rejeitada => [self::Pendente],
        }, true);
    }
}
