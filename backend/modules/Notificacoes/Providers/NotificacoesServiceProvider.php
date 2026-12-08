<?php

namespace Modules\Notificacoes\Providers;

use Illuminate\Contracts\Mail\Mailer;
use Modules\Agenda\Events\AusenciaRegistada;
use Modules\Instituicoes\Events\AdesaoSolicitada;
use Modules\Instituicoes\Events\InstituicaoEstadoAlterado;
use Modules\Marcacoes\Events\LembreteConsultaDevido;
use Modules\Marcacoes\Events\MarcacaoCancelada;
use Modules\Marcacoes\Events\MarcacaoConfirmada;
use Modules\Marcacoes\Events\MarcacaoCriada;
use Modules\Marcacoes\Events\MarcacaoReagendada;
use Modules\Notificacoes\Listeners\AvisarAusenciaDoMedico;
use Modules\Notificacoes\Listeners\AvisarEstadoDaInstituicao;
use Modules\Notificacoes\Listeners\AvisarRespostaDeSuporte;
use Modules\Notificacoes\Listeners\NotificarMarcacao;
use Modules\Notificacoes\Repositories\Contracts\NotificacaoRepositoryInterface;
use Modules\Notificacoes\Repositories\Eloquent\NotificacaoRepository;
use Modules\Notificacoes\Services\Canais\EmailCanal;
use Modules\Notificacoes\Services\Canais\MensagemCurtaCanal;
use Modules\Notificacoes\Services\NotificacaoService;
use Modules\Shared\Providers\ModuleServiceProvider;
use Modules\Suporte\Events\TicketRespondido;

class NotificacoesServiceProvider extends ModuleServiceProvider
{
    protected string $module = 'Notificacoes';

    public array $bindings = [
        NotificacaoRepositoryInterface::class => NotificacaoRepository::class,
    ];

    protected array $listen = [
        MarcacaoCriada::class => [NotificarMarcacao::class],
        MarcacaoConfirmada::class => [NotificarMarcacao::class],
        MarcacaoCancelada::class => [NotificarMarcacao::class],
        MarcacaoReagendada::class => [NotificarMarcacao::class],
        LembreteConsultaDevido::class => [NotificarMarcacao::class],
        TicketRespondido::class => [AvisarRespostaDeSuporte::class],
        AdesaoSolicitada::class => [AvisarEstadoDaInstituicao::class],
        InstituicaoEstadoAlterado::class => [AvisarEstadoDaInstituicao::class],
        AusenciaRegistada::class => [AvisarAusenciaDoMedico::class],
    ];

    public function register(): void
    {
        $this->app->when(NotificacaoService::class)->needs('$canais')->give(fn ($app) => [
            'whatsapp' => new MensagemCurtaCanal('whatsapp', (string) config('sobacare.notificacoes.whatsapp_driver')),
            'sms' => new MensagemCurtaCanal('sms', (string) config('sobacare.notificacoes.sms_driver')),
            'email' => new EmailCanal($app->make(Mailer::class)),
        ]);
    }

    protected function bootModule(): void
    {
        $this->loadViewsFrom($this->modulePath().'/resources/views', 'notificacoes');
    }
}
