<?php

namespace Modules\Shared\Providers;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Base de todos os módulos. Um módulo declara aqui, num só sítio, tudo o que liga ao resto da aplicação:
 * implementações dos repositórios, políticas, eventos, rotas e migrações. Assim, extrair um módulo
 * para um microserviço é levar a pasta modules/<Nome> e este provider.
 */
abstract class ModuleServiceProvider extends ServiceProvider
{
    /** Nome do módulo (igual ao da pasta em modules/). */
    protected string $module;

    /**
     * Contratos (interfaces) => implementações. Repositórios e API pública do módulo.
     *
     * @var array<class-string, class-string>
     */
    public array $bindings = [];

    /**
     * Modelo => Policy.
     *
     * @var array<class-string, class-string>
     */
    protected array $policies = [];

    /**
     * Evento => [listeners].
     *
     * @var array<class-string, list<class-string>>
     */
    protected array $listen = [];

    public function boot(): void
    {
        $path = $this->modulePath();

        if (is_dir("$path/Database/Migrations")) {
            $this->loadMigrationsFrom("$path/Database/Migrations");
        }

        foreach ($this->policies as $model => $policy) {
            Gate::policy($model, $policy);
        }

        foreach ($this->listen as $event => $listeners) {
            foreach ($listeners as $listener) {
                Event::listen($event, $listener);
            }
        }

        if (! $this->app->routesAreCached()) {
            $this->loadModuleRoutes($path);
        }

        $this->bootModule();
    }

    /** Ponto de extensão para o que for específico do módulo (comandos, canais, agendamentos…). */
    protected function bootModule(): void {}

    protected function modulePath(): string
    {
        return base_path('modules/'.$this->module);
    }

    /**
     * Rotas por domínio e por módulo: Routes/<portal>.php recebe o prefixo e os middlewares do portal
     * (config/modules.php). O nome das rotas fica "<portal>.<módulo>.<acção>".
     */
    private function loadModuleRoutes(string $path): void
    {
        foreach (config('modules.portals', []) as $portal => $options) {
            $file = "$path/Routes/$portal.php";
            if (! is_file($file)) {
                continue;
            }

            Route::prefix($options['prefix'])
                ->middleware($options['middleware'])
                ->name($portal.'.'.strtolower($this->module).'.')
                ->group($file);
        }
    }
}
