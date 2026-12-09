<?php

namespace Modules\Marcacoes\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Modules\Agenda\Contracts\OcupacaoProvider;
use Modules\Marcacoes\Console\ConfirmarExpiradasCommand;
use Modules\Marcacoes\Console\EnviarLembretesCommand;
use Modules\Marcacoes\Contracts\MarcacaoDirectory;
use Modules\Marcacoes\Events\MarcacaoCancelada;
use Modules\Marcacoes\Events\MarcacaoConcluida;
use Modules\Marcacoes\Events\MarcacaoConfirmada;
use Modules\Marcacoes\Events\MarcacaoCriada;
use Modules\Marcacoes\Events\MarcacaoReagendada;
use Modules\Marcacoes\Listeners\DifundirMarcacao;
use Modules\Marcacoes\Listeners\GerirListaDeEspera;
use Modules\Marcacoes\Listeners\SeguirFusaoDeFichas;
use Modules\Marcacoes\Repositories\Contracts\ListaEsperaRepositoryInterface;
use Modules\Marcacoes\Repositories\Contracts\MarcacaoRepositoryInterface;
use Modules\Marcacoes\Repositories\Eloquent\ListaEsperaRepository;
use Modules\Marcacoes\Repositories\Eloquent\MarcacaoRepository;
use Modules\Marcacoes\Services\Exportacao\ConsultasExporter;
use Modules\Marcacoes\Services\MarcacaoDirectoryService;
use Modules\Marcacoes\Services\OcupacaoDasMarcacoes;
use Modules\Pacientes\Events\FichasFundidas;
use Modules\Shared\Contracts\PersonalDataExporter;
use Modules\Shared\Providers\ModuleServiceProvider;

class MarcacoesServiceProvider extends ModuleServiceProvider
{
    protected string $module = 'Marcacoes';

    public array $bindings = [
        MarcacaoRepositoryInterface::class => MarcacaoRepository::class,
        ListaEsperaRepositoryInterface::class => ListaEsperaRepository::class,
        MarcacaoDirectory::class => MarcacaoDirectoryService::class,
        // A Agenda passa a descontar as consultas marcadas (inversão de dependência).
        OcupacaoProvider::class => OcupacaoDasMarcacoes::class,
    ];

    protected array $listen = [
        MarcacaoCriada::class => [DifundirMarcacao::class, GerirListaDeEspera::class],
        MarcacaoConfirmada::class => [DifundirMarcacao::class],
        MarcacaoCancelada::class => [DifundirMarcacao::class, GerirListaDeEspera::class],
        MarcacaoReagendada::class => [DifundirMarcacao::class],
        MarcacaoConcluida::class => [DifundirMarcacao::class],
        FichasFundidas::class => [SeguirFusaoDeFichas::class],
    ];

    public function register(): void
    {
        $this->app->tag([ConsultasExporter::class], PersonalDataExporter::TAG);
    }

    protected function bootModule(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([EnviarLembretesCommand::class, ConfirmarExpiradasCommand::class]);
        }

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule) {
            $schedule->command('marcacoes:lembretes')->everyTenMinutes()->withoutOverlapping();
            $schedule->command('marcacoes:confirmar-expiradas')->everyTenMinutes()->withoutOverlapping();
        });
    }
}
