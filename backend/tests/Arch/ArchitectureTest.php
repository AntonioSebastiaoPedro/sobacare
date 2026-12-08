<?php

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Route;
use Modules\Shared\Http\Controllers\Controller;
use Modules\Shared\Http\Requests\ApiRequest;

/*
|--------------------------------------------------------------------------
| Regras da arquitectura (ver docs/arquitectura.md)
|--------------------------------------------------------------------------
| 1. Controllers finos: sem consultas, sem validação, sem modelos.
| 2. Todas as rotas da API recebem uma FormRequest.
| 3. Consultas só nos repositórios, que implementam um contrato.
| 4. Um módulo só conhece os Contracts (e eventos) dos outros módulos.
*/

$modules = array_values(array_filter(
    array_map('basename', glob(dirname(__DIR__, 2).'/modules/*', GLOB_ONLYDIR)),
    fn (string $module) => $module !== 'Shared',
));

arch('o kernel Shared não depende de nenhum módulo')
    ->expect('Modules\Shared')
    ->not->toUse(array_map(fn ($m) => "Modules\\$m", $modules));

arch('as requests dos módulos estendem a ApiRequest')
    ->expect(array_map(fn ($m) => "Modules\\$m\\Http\\Requests", $modules))
    ->classes()
    ->toExtend(ApiRequest::class);

arch('nada de debug esquecido')
    ->expect(['dd', 'dump', 'ray', 'var_dump', 'print_r'])
    ->not->toBeUsed();

foreach ($modules as $module) {
    arch("$module: controllers sem consultas, validação nem modelos")
        ->expect("Modules\\$module\\Http\\Controllers")
        ->toExtend(Controller::class)
        ->not->toUse([
            'Illuminate\Support\Facades\DB',
            'Illuminate\Support\Facades\Validator',
            'Illuminate\Database\Eloquent\Builder',
            'Illuminate\Database\Query\Builder',
            "Modules\\$module\\Models",
            "Modules\\$module\\Repositories",
        ]);

    arch("$module: consultas só nos repositórios")
        ->expect([
            "Modules\\$module\\Services",
            "Modules\\$module\\Http",
            "Modules\\$module\\Listeners",
            "Modules\\$module\\Jobs",
        ])
        ->not->toUse(['Illuminate\Database\Eloquent\Builder', 'Illuminate\Database\Query\Builder']);

    arch("$module: services não dependem da camada HTTP")
        ->expect("Modules\\$module\\Services")
        ->not->toUse(["Modules\\$module\\Http", 'Illuminate\Http\Request']);

    $others = array_values(array_diff($modules, [$module]));
    $internals = [];
    foreach ($others as $other) {
        foreach (['Models', 'Services', 'Repositories', 'Http', 'DTOs', 'Policies', 'Listeners', 'Jobs', 'Database'] as $layer) {
            $internals[] = "Modules\\$other\\$layer";
        }
    }

    arch("$module: só usa os Contracts e eventos dos outros módulos")
        ->expect("Modules\\$module")
        ->not->toUse($internals);
}

test('os repositórios Eloquent implementam um contrato do próprio módulo', function () use ($modules) {
    foreach ($modules as $module) {
        foreach (glob(base_path("modules/$module/Repositories/Eloquent/*.php")) as $file) {
            $class = "Modules\\$module\\Repositories\\Eloquent\\".basename($file, '.php');
            $contracts = array_filter(
                class_implements($class),
                fn (string $interface) => str_starts_with($interface, "Modules\\$module\\Repositories\\Contracts\\"),
            );
            expect($contracts)->not->toBeEmpty("$class não implementa nenhum contrato de Repositories/Contracts");
        }
    }
});

test('todas as rotas da API recebem uma FormRequest', function () {
    $semRequest = [];

    foreach (Route::getRoutes() as $route) {
        if (! str_starts_with($route->uri(), 'api/') || ! is_string($route->getAction('uses'))) {
            continue;
        }

        [$class, $method] = explode('@', $route->getAction('uses'));
        $parameters = (new ReflectionMethod($class, $method))->getParameters();
        $temRequest = collect($parameters)->contains(function (ReflectionParameter $parameter) {
            $type = $parameter->getType();

            return $type instanceof ReflectionNamedType && is_subclass_of($type->getName(), FormRequest::class);
        });

        if (! $temRequest) {
            $semRequest[] = $route->methods()[0].' '.$route->uri();
        }
    }

    expect($semRequest)->toBeEmpty('Rotas sem FormRequest: '.implode(', ', $semRequest));
});
