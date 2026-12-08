<?php

namespace Modules\Agenda\Providers;

use Modules\Agenda\Contracts\AgendaProvider;
use Modules\Agenda\Contracts\OcupacaoProvider;
use Modules\Agenda\Repositories\Contracts\BloqueioRepositoryInterface;
use Modules\Agenda\Repositories\Contracts\ExcepcaoCalendarioRepositoryInterface;
use Modules\Agenda\Repositories\Contracts\HorarioRepositoryInterface;
use Modules\Agenda\Repositories\Eloquent\BloqueioRepository;
use Modules\Agenda\Repositories\Eloquent\ExcepcaoCalendarioRepository;
use Modules\Agenda\Repositories\Eloquent\HorarioRepository;
use Modules\Agenda\Services\NativeAgendaProvider;
use Modules\Agenda\Services\SemOcupacoes;
use Modules\Shared\Providers\ModuleServiceProvider;

class AgendaServiceProvider extends ModuleServiceProvider
{
    protected string $module = 'Agenda';

    public array $bindings = [
        HorarioRepositoryInterface::class => HorarioRepository::class,
        BloqueioRepositoryInterface::class => BloqueioRepository::class,
        ExcepcaoCalendarioRepositoryInterface::class => ExcepcaoCalendarioRepository::class,
        // Modo Standalone. Quando existir integração por API, escolher a implementação pelo modo da instituição.
        AgendaProvider::class => NativeAgendaProvider::class,
    ];

    public function register(): void
    {
        // Só se nenhum módulo (Marcacoes) já tiver registado a sua implementação.
        $this->app->bindIf(OcupacaoProvider::class, SemOcupacoes::class);
    }
}
