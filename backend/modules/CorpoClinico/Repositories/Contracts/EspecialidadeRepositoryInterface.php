<?php

namespace Modules\CorpoClinico\Repositories\Contracts;

use Illuminate\Support\Collection;
use Modules\CorpoClinico\Models\Especialidade;
use Modules\Shared\Repositories\Contracts\RepositoryInterface;

/**
 * @extends RepositoryInterface<Especialidade>
 */
interface EspecialidadeRepositoryInterface extends RepositoryInterface
{
    /** @return Collection<int, Especialidade> */
    public function listar(?string $pesquisa, bool $soActivas): Collection;

    /**
     * @param  list<string>  $ids
     * @return Collection<int, Especialidade>
     */
    public function findMany(array $ids): Collection;
}
