<?php

namespace Modules\Shared\Providers;

use Modules\Shared\Console\MakeModuleCommand;
use Modules\Shared\Tenancy\TenantContext;

class SharedServiceProvider extends ModuleServiceProvider
{
    protected string $module = 'Shared';

    public function register(): void
    {
        // Um por pedido: preenchido pelo middleware "tenant" (módulo Instituicoes).
        $this->app->scoped(TenantContext::class);
    }

    protected function bootModule(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([MakeModuleCommand::class]);
        }
    }
}
