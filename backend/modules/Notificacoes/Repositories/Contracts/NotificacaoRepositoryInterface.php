<?php

namespace Modules\Notificacoes\Repositories\Contracts;

use Modules\Notificacoes\Models\Notificacao;
use Modules\Shared\Repositories\Contracts\RepositoryInterface;

/**
 * @extends RepositoryInterface<Notificacao>
 */
interface NotificacaoRepositoryInterface extends RepositoryInterface
{
    /** Já houve um envio com sucesso deste tipo para esta referência e canal (evita duplicados em re-tentativas). */
    public function jaEnviada(string $referenciaId, string $tipo, string $canal): bool;
}
