<?php

namespace Modules\Notificacoes\Listeners;

use Illuminate\Contracts\Queue\ShouldQueue;
use Modules\Instituicoes\Events\AdesaoSolicitada;
use Modules\Instituicoes\Events\InstituicaoEstadoAlterado;
use Modules\Notificacoes\Services\NotificacaoService;

/** Adesões (aviso aos super-admins) e mudanças de estado (aviso aos administradores da instituição). */
class AvisarEstadoDaInstituicao implements ShouldQueue
{
    public int $tries = 3;

    /** Só depois do commit: o evento pode ser disparado dentro de uma transacção. */
    public bool $afterCommit = true;

    /** @var list<int> */
    public array $backoff = [30, 120, 600];

    public function __construct(private readonly NotificacaoService $notificacoes) {}

    public function handle(AdesaoSolicitada|InstituicaoEstadoAlterado $evento): void
    {
        if ($evento instanceof AdesaoSolicitada) {
            $this->notificacoes->avisarNovaAdesao($evento->instituicaoId, $evento->responsavelId);

            return;
        }

        $this->notificacoes->avisarEstadoInstituicao($evento->instituicaoId, $evento->de, $evento->para, $evento->motivo);
    }
}
