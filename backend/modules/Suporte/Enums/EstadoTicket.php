<?php

namespace Modules\Suporte\Enums;

enum EstadoTicket: string
{
    case Aberto = 'aberto';
    case EmAnalise = 'em_analise';
    case Resolvido = 'resolvido';
    case Fechado = 'fechado';
}
