<?php

namespace Modules\Auditoria\Repositories\Eloquent;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Modules\Auditoria\DTOs\FiltroAuditoriaData;
use Modules\Auditoria\Models\RegistoAuditoria;
use Modules\Auditoria\Repositories\Contracts\AuditoriaRepositoryInterface;
use Modules\Shared\Repositories\Eloquent\BaseRepository;

/**
 * @extends BaseRepository<RegistoAuditoria>
 */
class AuditoriaRepository extends BaseRepository implements AuditoriaRepositoryInterface
{
    protected function model(): string
    {
        return RegistoAuditoria::class;
    }

    public function paginate(FiltroAuditoriaData $filtro): LengthAwarePaginator
    {
        return $this->query()
            ->when($filtro->modulo, fn (Builder $q, string $v) => $q->where('modulo', $v))
            ->when($filtro->accao, fn (Builder $q, string $v) => $q->where('accao', $v))
            ->when($filtro->instituicaoId, fn (Builder $q, string $v) => $q->where('instituicao_id', $v))
            ->when($filtro->de, fn (Builder $q, string $v) => $q->where('created_at', '>=', $v))
            ->when($filtro->ate, fn (Builder $q, string $v) => $q->where('created_at', '<=', $v.' 23:59:59'))
            ->when($filtro->pesquisa, function (Builder $q, string $v) {
                $termo = '%'.mb_strtolower($v).'%';
                $q->where(fn (Builder $w) => $w->whereRaw('lower(descricao) like ?', [$termo])->orWhereRaw('lower(coalesce(actor_nome, \'\')) like ?', [$termo]));
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id') // UUID v7: desempata registos do mesmo segundo pela ordem real
            ->paginate($this->perPage($filtro->perPage, 30));
    }
}
