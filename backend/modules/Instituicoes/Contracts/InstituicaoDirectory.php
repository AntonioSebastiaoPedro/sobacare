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

    /** @return array{por_estado: array<string, int>, activas_por_plano: array<string, int>, activas_por_modo: array<string, int>, novas_30d: int} */
    public function estatisticasGlobais(): array;

    /**
     * Todas as instituições (relatório da rede).
     *
     * @return list<InstituicaoSummary>
     */
    public function todas(): array;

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

    /**
     * Garante que a pessoa tem conta de equipa e pertence à instituição com este papel
     * (cria a conta e envia o link para definir a senha, se for nova). Devolve o id do utilizador.
     */
    public function garantirMembro(string $instituicaoId, string $nome, string $email, ?string $telefone, string $papel): string;

    /**
     * Administradores activos da instituição (o responsável da adesão e os que foram acrescentados).
     *
     * @return list<string> ids dos utilizadores
     */
    public function administradoresDe(string $instituicaoId): array;

    /** A unidade existe, está activa e pertence à instituição. */
    public function unidadePertence(string $instituicaoId, string $unidadeId): bool;
}
