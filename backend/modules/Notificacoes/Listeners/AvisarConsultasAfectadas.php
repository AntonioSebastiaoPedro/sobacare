<?php

namespace Modules\Notificacoes\Listeners;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Modules\Agenda\Events\AusenciaRegistada;
use Modules\Agenda\Events\EncerramentoRegistado;
use Modules\Marcacoes\Contracts\MarcacaoDirectory;
use Modules\Notificacoes\Enums\TipoNotificacao;
use Modules\Notificacoes\Services\NotificacaoService;

/**
 * Uma ausência do médico ou um dia em que a instituição fecha coincide com consultas já marcadas: avisa cada
 * paciente (pelos canais habituais). A consulta não é cancelada: a instituição decide se a remarca ou cancela.
 */
class AvisarConsultasAfectadas implements ShouldQueue
{
    public int $tries = 3;

    /** Só depois do commit: o evento pode ser disparado dentro de uma transacção. */
    public bool $afterCommit = true;

    /** @var list<int> */
    public array $backoff = [30, 120, 600];

    public function __construct(
        private readonly NotificacaoService $notificacoes,
        private readonly MarcacaoDirectory $marcacoes,
    ) {}

    public function handle(AusenciaRegistada|EncerramentoRegistado $evento): void
    {
        if ($evento instanceof AusenciaRegistada) {
            $tipo = TipoNotificacao::MedicoAusente;
            $afectadas = $this->marcacoes->activasDoMedicoEntre(
                $evento->medicoId, CarbonImmutable::parse($evento->inicio), CarbonImmutable::parse($evento->fim),
            );
        } else {
            $tipo = TipoNotificacao::InstituicaoEncerrada;
            $dia = CarbonImmutable::parse($evento->data, config('app.timezone'));
            $afectadas = $this->marcacoes->activasDaInstituicaoEntre($evento->instituicaoId, $dia->startOfDay(), $dia->endOfDay());
        }

        foreach ($afectadas as $marcacao) {
            $this->notificacoes->notificarMarcacao($tipo, $marcacao);
        }
    }
}
