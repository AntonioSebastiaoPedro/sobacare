<?php

namespace Modules\Instituicoes\Repositories\Eloquent;

use Illuminate\Support\Collection;
use Modules\Instituicoes\Models\Departamento;
use Modules\Instituicoes\Repositories\Contracts\DepartamentoRepositoryInterface;
use Modules\Shared\Repositories\Eloquent\BaseRepository;

/**
 * @extends BaseRepository<Departamento>
 */
class DepartamentoRepository extends BaseRepository implements DepartamentoRepositoryInterface
{
    protected function model(): string
    {
        return Departamento::class;
    }

    public function listar(?string $unidadeId): Collection
    {
        return $this->query()
            ->with('unidade:id,nome')
            ->when($unidadeId, fn ($q) => $q->where('unidade_id', $unidadeId))
            ->orderBy('categoria')
            ->orderBy('nome')
            ->get();
    }
}
