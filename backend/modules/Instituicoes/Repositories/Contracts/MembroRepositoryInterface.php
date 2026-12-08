<?php

namespace Modules\Instituicoes\Repositories\Contracts;

use Illuminate\Support\Collection;
use Modules\Instituicoes\Enums\PapelMembro;
use Modules\Instituicoes\Models\Membro;
use Modules\Shared\Repositories\Contracts\RepositoryInterface;

/**
 * @extends RepositoryInterface<Membro>
 */
interface MembroRepositoryInterface extends RepositoryInterface
{
    /** @return Collection<int, Membro> pertenças activas do utilizador, com a instituição (sem contexto) */
    public function pertencasActivas(string $userId): Collection;

    /** @return Collection<int, Membro> equipa da instituição do contexto */
    public function listar(): Collection;

    public function doUtilizadorNaInstituicao(string $instituicaoId, string $userId): ?Membro;

    public function existe(string $instituicaoId, string $userId): bool;

    public function contarActivosComPapel(string $instituicaoId, PapelMembro $papel): int;

    /** @return list<string> ids dos utilizadores activos com este papel na instituição */
    public function userIdsActivosComPapel(string $instituicaoId, PapelMembro $papel): array;
}
