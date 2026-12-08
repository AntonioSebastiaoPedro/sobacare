<?php

namespace Modules\Marcacoes\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Modules\Marcacoes\Contracts\DTOs\MarcacaoSummary;

/** Chegou a hora de lembrar o paciente da consulta (comando marcacoes:lembretes). */
class LembreteConsultaDevido
{
    use Dispatchable;

    public function __construct(public readonly MarcacaoSummary $marcacao) {}
}
