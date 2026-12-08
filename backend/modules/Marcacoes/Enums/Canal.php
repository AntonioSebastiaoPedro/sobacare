<?php

namespace Modules\Marcacoes\Enums;

/** Por onde a marcação entrou. */
enum Canal: string
{
    case PortalUtente = 'portal_utente';
    case Recepcao = 'recepcao';
}
