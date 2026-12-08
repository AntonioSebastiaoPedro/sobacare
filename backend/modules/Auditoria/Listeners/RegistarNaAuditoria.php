<?php

namespace Modules\Auditoria\Listeners;

use Illuminate\Support\Facades\Auth;
use Modules\Auditoria\Services\AuditoriaService;
use Modules\Auditoria\Services\TradutorDeEventos;

/**
 * Corre de forma síncrona, dentro do pedido, para saber quem fez a acção e de que IP.
 * Uma falha na auditoria não pode impedir a acção do utilizador: fica no log.
 */
class RegistarNaAuditoria
{
    public function __construct(
        private readonly TradutorDeEventos $tradutor,
        private readonly AuditoriaService $auditoria,
    ) {}

    public function handle(object $evento): void
    {
        $actor = Auth::id();
        $entrada = $this->tradutor->traduzir($evento, $actor !== null ? (string) $actor : null);

        if ($entrada !== null) {
            try {
                // Há IP quando a acção veio de um pedido HTTP (não de um comando ou de um job).
                $this->auditoria->registar($entrada, request()->route() !== null ? request()->ip() : null);
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }
}
