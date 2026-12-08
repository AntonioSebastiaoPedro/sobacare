<?php

namespace Modules\CorpoClinico\Repositories\Eloquent;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\CorpoClinico\Models\Especialidade;
use Modules\CorpoClinico\Repositories\Contracts\EspecialidadeRepositoryInterface;
use Modules\Shared\Repositories\Eloquent\BaseRepository;

/**
 * @extends BaseRepository<Especialidade>
 */
class EspecialidadeRepository extends BaseRepository implements EspecialidadeRepositoryInterface
{
    protected function model(): string
    {
        return Especialidade::class;
    }

    public function listar(?string $pesquisa, bool $soActivas): Collection
    {
        return $this->query()
            ->when($soActivas, fn (Builder $q) => $q->where('activa', true))
            ->when($pesquisa, function (Builder $q, string $termo) {
                $termo = '%'.mb_strtolower($termo).'%';
                $q->where(fn (Builder $w) => $w->whereRaw('lower(nome) like ?', [$termo])->orWhereRaw('lower(codigo) like ?', [$termo]));
            })
            ->orderBy('nome')
            ->get();
    }

    public function findMany(array $ids): Collection
    {
        return $this->query()->whereIn('id', $ids)->get();
    }
}
