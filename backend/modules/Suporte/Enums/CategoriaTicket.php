<?php

namespace Modules\Suporte\Enums;

enum CategoriaTicket: string
{
    case Marcacao = 'marcacao';
    case Conta = 'conta';
    case Instituicao = 'instituicao';
    case Notificacoes = 'notificacoes';
    case Outro = 'outro';

    public function label(): string
    {
        return match ($this) {
            self::Marcacao => 'Marcação de consultas',
            self::Conta => 'Conta e acesso',
            self::Instituicao => 'Instituição / parceria',
            self::Notificacoes => 'Notificações',
            self::Outro => 'Outro assunto',
        };
    }
}
