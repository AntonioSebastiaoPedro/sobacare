<?php

namespace Modules\Notificacoes\Repositories\Eloquent;

use Modules\Notificacoes\Models\Notificacao;
use Modules\Notificacoes\Repositories\Contracts\NotificacaoRepositoryInterface;
use Modules\Shared\Repositories\Eloquent\BaseRepository;

/**
 * @extends BaseRepository<Notificacao>
 */
class NotificacaoRepository extends BaseRepository implements NotificacaoRepositoryInterface
{
    protected function model(): string
    {
        return Notificacao::class;
    }

    public function jaEnviada(string $referenciaId, string $tipo, string $canal): bool
    {
        return $this->query()
            ->where('referencia_id', $referenciaId)
            ->where('tipo', $tipo)
            ->where('canal', $canal)
            ->where('estado', 'enviada')
            ->exists();
    }
}
