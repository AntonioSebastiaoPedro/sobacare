<?php

namespace Modules\Relatorios\Providers;

use Modules\Shared\Providers\ModuleServiceProvider;

/** Módulo só de leitura: compõe as estatísticas que cada módulo expõe no seu contrato público. */
class RelatoriosServiceProvider extends ModuleServiceProvider
{
    protected string $module = 'Relatorios';
}
