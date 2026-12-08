<?php

namespace Modules\Shared\Console;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;

/**
 * php artisan make:module Nome  (ou: make module name=Nome)
 * Cria a estrutura-padrão de um módulo (ver docs/modulos.md).
 */
class MakeModuleCommand extends Command
{
    protected $signature = 'make:module {name : Nome do módulo em PascalCase, ex.: Faturacao}';

    protected $description = 'Cria um novo módulo em modules/ com a estrutura-padrão da SobaCare';

    private const DIRECTORIES = [
        'Contracts', 'DTOs', 'Enums', 'Events', 'Listeners', 'Jobs', 'Models', 'Policies',
        'Http/Controllers', 'Http/Requests', 'Http/Resources',
        'Repositories/Contracts', 'Repositories/Eloquent', 'Services', 'Providers', 'Routes',
        'Database/Migrations', 'Database/Factories', 'Database/Seeders', 'Tests/Feature', 'Tests/Unit',
    ];

    public function handle(Filesystem $files): int
    {
        $name = Str::studly($this->argument('name'));
        $path = base_path("modules/$name");

        if ($files->exists($path)) {
            $this->components->error("O módulo $name já existe.");

            return self::FAILURE;
        }

        foreach (self::DIRECTORIES as $directory) {
            $files->ensureDirectoryExists("$path/$directory");
            $files->put("$path/$directory/.gitkeep", '');
        }

        $stub = $files->get(__DIR__.'/stubs/provider.stub');
        $files->put("$path/Providers/{$name}ServiceProvider.php", str_replace('{{ module }}', $name, $stub));
        $files->delete("$path/Providers/.gitkeep");

        $this->components->info("Módulo $name criado em modules/$name.");
        $this->components->bulletList([
            "Acrescente '$name' a config/modules.php (enabled).",
            'Rotas: Routes/{public,utente,instituicao,admin}.php (só os portais que o módulo usa).',
        ]);

        return self::SUCCESS;
    }
}

