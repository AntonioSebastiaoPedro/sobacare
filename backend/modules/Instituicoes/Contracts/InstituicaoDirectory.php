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

    public function isActiva(string $id): bool;

    public function findUnidade(string $unidadeId): ?UnidadeSummary;

    /**
     * @param  list<string>  $ids
     * @return array<string, UnidadeSummary> indexado pelo id
     */
    public function findUnidades(array $ids): array;

    /** A unidade existe, está activa e pertence à instituição. */
    public function unidadePertence(string $instituicaoId, string $unidadeId): bool;
}
