<?php

namespace Modules\Instituicoes\Services;

use Illuminate\Support\Collection;
use Modules\Instituicoes\Models\Membro;
use Modules\Instituicoes\Repositories\Contracts\MembroRepositoryInterface;

/** Instituições a que um utilizador (staff) pertence: o frontend usa-as para escolher o contexto. */
class MinhasInstituicoesService
{
    public function __construct(private readonly MembroRepositoryInterface $membros) {}

    /** @return Collection<int, Membro> */
    public function listar(string $userId): Collection
    {
        return $this->membros->pertencasActivas($userId);
    }
}
