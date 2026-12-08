<?php

namespace Modules\CorpoClinico\Providers;

use Modules\CorpoClinico\Contracts\MedicoDirectory;
use Modules\CorpoClinico\Repositories\Contracts\EspecialidadeRepositoryInterface;
use Modules\CorpoClinico\Repositories\Contracts\MedicoRepositoryInterface;
use Modules\CorpoClinico\Repositories\Contracts\OfertaRepositoryInterface;
use Modules\CorpoClinico\Repositories\Eloquent\EspecialidadeRepository;
use Modules\CorpoClinico\Repositories\Eloquent\MedicoRepository;
use Modules\CorpoClinico\Repositories\Eloquent\OfertaRepository;
use Modules\CorpoClinico\Services\MedicoDirectoryService;
use Modules\Shared\Providers\ModuleServiceProvider;

class CorpoClinicoServiceProvider extends ModuleServiceProvider
{
    protected string $module = 'CorpoClinico';

    public array $bindings = [
        EspecialidadeRepositoryInterface::class => EspecialidadeRepository::class,
        OfertaRepositoryInterface::class => OfertaRepository::class,
        MedicoRepositoryInterface::class => MedicoRepository::class,
        MedicoDirectory::class => MedicoDirectoryService::class,
    ];
}
