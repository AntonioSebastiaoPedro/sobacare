<?php

namespace Modules\Auditoria\Providers;

use Illuminate\Support\Facades\Event;
use Modules\Auditoria\Listeners\RegistarNaAuditoria;
use Modules\Auditoria\Repositories\Contracts\AuditoriaRepositoryInterface;
use Modules\Auditoria\Repositories\Eloquent\AuditoriaRepository;
use Modules\Auditoria\Services\TradutorDeEventos;
use Modules\Shared\Providers\ModuleServiceProvider;

class AuditoriaServiceProvider extends ModuleServiceProvider
{
    protected string $module = 'Auditoria';

    public array $bindings = [
        AuditoriaRepositoryInterface::class => AuditoriaRepository::class,
    ];

    protected function bootModule(): void
    {
        foreach (TradutorDeEventos::EVENTOS as $evento) {
            Event::listen($evento, RegistarNaAuditoria::class);
        }
    }
}
