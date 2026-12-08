<?php

namespace Modules\Agenda\Repositories\Eloquent;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\Agenda\Models\Bloqueio;
use Modules\Agenda\Repositories\Contracts\BloqueioRepositoryInterface;
use Modules\Shared\Repositories\Eloquent\BaseRepository;

/**
 * @extends BaseRepository<Bloqueio>
 */
class BloqueioRepository extends BaseRepository implements BloqueioRepositoryInterface
{
    protected function model(): string
    {
        return Bloqueio::class;
    }

    public function listar(?string $medicoId): Collection
    {
        return $this->query()
            ->when($medicoId, fn (Builder $q, string $id) => $q->where('medico_id', $id))
            ->where('fim', '>=', now()->startOfDay())
            ->orderBy('inicio')
            ->get();
    }

    public function doMedicoEntre(string $medicoId, CarbonImmutable $de, CarbonImmutable $ate): Collection
    {
        return $this->query()->withoutGlobalScopes()
            ->where('medico_id', $medicoId)
            ->where('inicio', '<', $ate)
            ->where('fim', '>', $de)
            ->get();
    }
}
