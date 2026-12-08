<?php

namespace Modules\Instituicoes\Repositories\Contracts;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Modules\Instituicoes\DTOs\FiltroInstituicoesData;
use Modules\Instituicoes\Models\Instituicao;
use Modules\Shared\Repositories\Contracts\RepositoryInterface;

/**
 * @extends RepositoryInterface<Instituicao>
 */
interface InstituicaoRepositoryInterface extends RepositoryInterface
{
    public function slugExists(string $slug): bool;

    public function findBySlug(string $slug): ?Instituicao;

    /** Instituição activa com as unidades activas (página pública). */
    public function findActivaBySlug(string $slug): ?Instituicao;

    /** @return LengthAwarePaginator<int, Instituicao> */
    public function paginate(FiltroInstituicoesData $filtro): LengthAwarePaginator;

    /** @return LengthAwarePaginator<int, Instituicao> só activas (pesquisa pública) */
    public function paginateActivas(FiltroInstituicoesData $filtro): LengthAwarePaginator;

    /** @return list<string> */
    public function idsActivas(?string $provincia): array;

    /** @return array<string, int> valor => total, só instituições activas ($coluna: plano | modo_conectividade) */
    public function contagemActivasPor(string $coluna): array;

    public function criadasDesde(CarbonImmutable $desde): int;

    /** @return Collection<int, Instituicao> */
    public function todas(): Collection;

    /** @return array<string, int> estado => total */
    public function contagemPorEstado(): array;

    /**
     * @param  list<string>  $ids
     * @return Collection<int, Instituicao>
     */
    public function findMany(array $ids): Collection;
}
