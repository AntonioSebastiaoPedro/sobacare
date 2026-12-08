<?php

namespace Modules\Instituicoes\Providers;

use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Broadcast;
use Modules\Instituicoes\Broadcasting\InstituicaoChannel;
use Modules\Instituicoes\Contracts\InstituicaoDirectory;
use Modules\Instituicoes\Http\Middleware\ResolveTenant;
use Modules\Instituicoes\Repositories\Contracts\DepartamentoRepositoryInterface;
use Modules\Instituicoes\Repositories\Contracts\InstituicaoRepositoryInterface;
use Modules\Instituicoes\Repositories\Contracts\MembroRepositoryInterface;
use Modules\Instituicoes\Repositories\Contracts\UnidadeRepositoryInterface;
use Modules\Instituicoes\Repositories\Eloquent\DepartamentoRepository;
use Modules\Instituicoes\Repositories\Eloquent\InstituicaoRepository;
use Modules\Instituicoes\Repositories\Eloquent\MembroRepository;
use Modules\Instituicoes\Repositories\Eloquent\UnidadeRepository;
use Modules\Instituicoes\Services\InstituicaoDirectoryService;
use Modules\Shared\Providers\ModuleServiceProvider;

class InstituicoesServiceProvider extends ModuleServiceProvider
{
    protected string $module = 'Instituicoes';

    public array $bindings = [
        InstituicaoRepositoryInterface::class => InstituicaoRepository::class,
        UnidadeRepositoryInterface::class => UnidadeRepository::class,
        DepartamentoRepositoryInterface::class => DepartamentoRepository::class,
        MembroRepositoryInterface::class => MembroRepository::class,
        InstituicaoDirectory::class => InstituicaoDirectoryService::class,
    ];

    protected function bootModule(): void
    {
        $this->app->make(Router::class)->aliasMiddleware('tenant', ResolveTenant::class);

        // Tempo real da recepção (marcações novas, confirmadas, canceladas…).
        Broadcast::channel('instituicao.{instituicaoId}', InstituicaoChannel::class);
    }
}
