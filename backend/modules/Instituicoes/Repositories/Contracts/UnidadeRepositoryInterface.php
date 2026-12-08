<?php

namespace Modules\Instituicoes\Repositories\Contracts;

use Illuminate\Support\Collection;
use Modules\Instituicoes\Models\Unidade;
use Modules\Shared\Repositories\Contracts\RepositoryInterface;

/**
 * @extends RepositoryInterface<Unidade>
 */
interface UnidadeRepositoryInterface extends RepositoryInterface
{
    /** @return Collection<int, Unidade> unidades da instituição do contexto */
    public function listar(): Collection;

    /** Sem depender do contexto (uso pelos outros módulos e no portal público). */
    public function findSemContexto(string $id): ?Unidade;

    /**
     * @param  list<string>  $ids
     * @return Collection<int, Unidade>
     */
    public function findManySemContexto(array $ids): Collection;

    /** @return Collection<int, Unidade> activas de uma instituição, sem depender do contexto */
    public function activasDe(string $instituicaoId): Collection;

    /** Garante uma só unidade principal por instituição. */
    public function desmarcarPrincipais(string $instituicaoId, string $excepto): void;

    public function contarActivas(string $instituicaoId): int;
}
