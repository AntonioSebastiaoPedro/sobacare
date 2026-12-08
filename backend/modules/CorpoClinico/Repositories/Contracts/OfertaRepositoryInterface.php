<?php

namespace Modules\CorpoClinico\Repositories\Contracts;

use Illuminate\Support\Collection;
use Modules\CorpoClinico\Models\EspecialidadeInstituicao;
use Modules\Shared\Repositories\Contracts\RepositoryInterface;

/**
 * Especialidades oferecidas pelas instituições.
 *
 * @extends RepositoryInterface<EspecialidadeInstituicao>
 */
interface OfertaRepositoryInterface extends RepositoryInterface
{
    /** @return Collection<int, EspecialidadeInstituicao> da instituição do contexto, com o catálogo e o nº de médicos activos */
    public function listar(): Collection;

    public function existe(string $instituicaoId, string $especialidadeId): bool;

    public function findSemContexto(string $instituicaoId, string $especialidadeId): ?EspecialidadeInstituicao;

    /**
     * @param  list<string>  $especialidadeIds
     * @return list<string> as que estão activas na instituição
     */
    public function filtrarActivas(string $instituicaoId, array $especialidadeIds): array;

    /**
     * Especialidades activas oferecidas por estas instituições (preço e duração para os utentes).
     *
     * @param  list<string>  $instituicaoIds
     * @return Collection<int, EspecialidadeInstituicao>
     */
    public function activasDasInstituicoes(array $instituicaoIds): Collection;
}
