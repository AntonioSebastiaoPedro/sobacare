<?php

namespace Modules\Pacientes\Providers;

use Modules\Identidade\Events\UtenteRegistado;
use Modules\Pacientes\Contracts\PacienteDirectory;
use Modules\Pacientes\Listeners\CriarFichaDoUtente;
use Modules\Pacientes\Repositories\Contracts\PacienteRepositoryInterface;
use Modules\Pacientes\Repositories\Eloquent\PacienteRepository;
use Modules\Pacientes\Services\PacienteDirectoryService;
use Modules\Shared\Providers\ModuleServiceProvider;

class PacientesServiceProvider extends ModuleServiceProvider
{
    protected string $module = 'Pacientes';

    public array $bindings = [
        PacienteRepositoryInterface::class => PacienteRepository::class,
        PacienteDirectory::class => PacienteDirectoryService::class,
    ];

    protected array $listen = [
        UtenteRegistado::class => [CriarFichaDoUtente::class],
    ];
}
