<?php

namespace Modules\Instituicoes\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Modules\Instituicoes\DTOs\FiltroInstituicoesData;
use Modules\Instituicoes\Models\Instituicao;
use Modules\Instituicoes\Repositories\Contracts\InstituicaoRepositoryInterface;
use Modules\Shared\Exceptions\DomainException;

/** Pesquisa de instituições pelos utentes (só as activas). */
class InstituicaoPublicaService
{
    public function __construct(private readonly InstituicaoRepositoryInterface $instituicoes) {}

    /** @return LengthAwarePaginator<int, Instituicao> */
    public function pesquisar(FiltroInstituicoesData $filtro): LengthAwarePaginator
    {
        return $this->instituicoes->paginateActivas($filtro);
    }

    public function mostrar(string $slug): Instituicao
    {
        return $this->instituicoes->findActivaBySlug($slug)
            ?? throw new DomainException('Instituição não encontrada.', 404);
    }
}
