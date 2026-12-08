<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Os módulos activos (config/modules.php) registam-se pelo seu próprio ServiceProvider.
        foreach (config('modules.enabled', []) as $module) {
            $provider = "Modules\\{$module}\\Providers\\{$module}ServiceProvider";
            if (class_exists($provider)) {
                $this->app->register($provider);
            }
        }
    }

    public function boot(): void
    {
        // Em desenvolvimento: falha cedo em lazy loading (N+1) e em atributos não preenchíveis.
        Model::shouldBeStrict(! $this->app->isProduction());
    }
}
