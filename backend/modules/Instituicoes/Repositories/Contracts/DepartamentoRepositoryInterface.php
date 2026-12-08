<?php

namespace Modules\Instituicoes\Repositories\Contracts;

use Illuminate\Support\Collection;
use Modules\Instituicoes\Models\Departamento;
use Modules\Shared\Repositories\Contracts\RepositoryInterface;

/**
 * @extends RepositoryInterface<Departamento>
 */
interface DepartamentoRepositoryInterface extends RepositoryInterface
{
    /** @return Collection<int, Departamento> da instituição do contexto, opcionalmente de uma unidade */
    public function listar(?string $unidadeId): Collection;
}
