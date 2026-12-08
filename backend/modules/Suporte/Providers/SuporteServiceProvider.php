<?php

namespace Modules\Suporte\Providers;

use Modules\Shared\Providers\ModuleServiceProvider;
use Modules\Suporte\Repositories\Contracts\TicketRepositoryInterface;
use Modules\Suporte\Repositories\Eloquent\TicketRepository;

class SuporteServiceProvider extends ModuleServiceProvider
{
    protected string $module = 'Suporte';

    public array $bindings = [
        TicketRepositoryInterface::class => TicketRepository::class,
    ];
}
