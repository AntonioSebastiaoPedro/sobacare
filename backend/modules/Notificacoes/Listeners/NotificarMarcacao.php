<?php

namespace Modules\Notificacoes\Listeners;

use Illuminate\Contracts\Queue\ShouldQueue;
use Modules\Marcacoes\Events\LembreteConsultaDevido;
use Modules\Marcacoes\Events\MarcacaoCancelada;
use Modules\Marcacoes\Events\MarcacaoConfirmada;
use Modules\Marcacoes\Events\MarcacaoCriada;
use Modules\Marcacoes\Events\MarcacaoReagendada;
use Modules\Notificacoes\Enums\TipoNotificacao;
use Modules\Notificacoes\Services\NotificacaoService;

/** Reage aos eventos de Marcacoes, na fila (o pedido do utente não espera pelo envio). */
class NotificarMarcacao implements ShouldQueue
{
    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [30, 120, 600];

    public function __construct(private readonly NotificacaoService $notificacoes) {}

    public function handle(MarcacaoCriada|MarcacaoConfirmada|MarcacaoCancelada|MarcacaoReagendada|LembreteConsultaDevido $evento): void
    {
        $marcacao = $evento->marcacao;

        $tipo = match (true) {
            $evento instanceof MarcacaoCriada => $marcacao->estado === 'confirmada' ? TipoNotificacao::ConsultaMarcada : TipoNotificacao::PedidoRecebido,
            $evento instanceof MarcacaoConfirmada => TipoNotificacao::ConsultaConfirmada,
            $evento instanceof MarcacaoCancelada => TipoNotificacao::ConsultaCancelada,
            $evento instanceof MarcacaoReagendada => TipoNotificacao::ConsultaReagendada,
            default => TipoNotificacao::Lembrete,
        };

        // Um reagendamento cancela a anterior: o aviso certo é o de reagendamento (enviado pela nova).
        if ($evento instanceof MarcacaoCancelada && str_starts_with((string) $marcacao->motivoCancelamento, 'Reagendada')) {
            return;
        }

        $this->notificacoes->notificarMarcacao($tipo, $marcacao, $evento instanceof MarcacaoReagendada ? $evento->inicioAnterior : null);
    }
}
