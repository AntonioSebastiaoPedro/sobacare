<?php

namespace Modules\Instituicoes\Enums;

/** Como a agenda da instituição funciona (secção 8 / 8.1). */
enum ModoConectividade: string
{
    /** A SobaCare é a agenda da instituição. */
    case Standalone = 'standalone';
    /** A agenda vive no sistema interno da instituição (integração por API). */
    case Api = 'api';
    case Hibrido = 'hibrido';

    public function label(): string
    {
        return match ($this) {
            self::Standalone => 'Standalone',
            self::Api => 'Integração API',
            self::Hibrido => 'Modo híbrido',
        };
    }
}
