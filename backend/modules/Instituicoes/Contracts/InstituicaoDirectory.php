<?php

namespace Modules\Instituicoes\Contracts;

use Modules\Instituicoes\Contracts\DTOs\InstituicaoSummary;
use Modules\Instituicoes\Contracts\DTOs\UnidadeSummary;

/** API pública do módulo Instituicoes para os outros módulos. */
interface InstituicaoDirectory
{
    public function find(string $id): ?InstituicaoSummary;

    /**
     * @param  list<string>  $ids
     * @return array<string, InstituicaoSummary> indexado pelo id
     */
    public function findMany(array $ids): array;

    public function findBySlug(string $slug): ?InstituicaoSummary;

    public function isActiva(string $id): bool;

    /** @return list<UnidadeSummary> unidades activas da instituição (a principal primeiro) */
    public function unidadesDe(string $instituicaoId): array;

    /**
     * IDs das instituições activas (pesquisa pública noutros módulos), opcionalmente de uma província.
     *
     * @return list<string>
     */
    public function idsActivas(?string $provincia = null): array;

    public function findUnidade(string $unidadeId): ?UnidadeSummary;

    /**
     * @param  list<string>  $ids
     * @return array<string, UnidadeSummary> indexado pelo id
     */
    public function findUnidades(array $ids): array;

    /** A unidade existe, está activa e pertence à instituição. */
    public function unidadePertence(string $instituicaoId, string $unidadeId): bool;
}
