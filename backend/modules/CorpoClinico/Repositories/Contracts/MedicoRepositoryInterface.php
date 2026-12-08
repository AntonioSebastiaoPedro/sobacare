<?php

namespace Modules\CorpoClinico\Repositories\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Modules\CorpoClinico\DTOs\FiltroMedicosData;
use Modules\CorpoClinico\Models\Medico;
use Modules\Shared\Repositories\Contracts\RepositoryInterface;

/**
 * @extends RepositoryInterface<Medico>
 */
interface MedicoRepositoryInterface extends RepositoryInterface
{
    /** @return LengthAwarePaginator<int, Medico> respeita o contexto (portal da instituição) */
    public function paginate(FiltroMedicosData $filtro): LengthAwarePaginator;

    /** @return LengthAwarePaginator<int, Medico> sem contexto (pesquisa pública e admin) */
    public function paginateSemContexto(FiltroMedicosData $filtro): LengthAwarePaginator;

    public function findSemContexto(string $id): ?Medico;

    /**
     * @param  list<string>  $ids
     * @return Collection<int, Medico>
     */
    public function findManySemContexto(array $ids): Collection;

    /** Médicos activos em toda a rede. */
    public function contarActivos(): int;

    public function doUtilizador(string $instituicaoId, string $userId): ?Medico;

    /** @return Collection<int, Medico> */
    public function activosDaInstituicao(string $instituicaoId): Collection;

    /** @param list<string> $especialidadeIds */
    public function sincronizarEspecialidades(Medico $medico, array $especialidadeIds): void;

    public function numeroOrdemEmUso(string $instituicaoId, string $numeroOrdem, ?string $exceptoId): bool;
}
