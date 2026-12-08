<?php

namespace Modules\CorpoClinico\Repositories\Eloquent;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\CorpoClinico\DTOs\FiltroMedicosData;
use Modules\CorpoClinico\Models\Medico;
use Modules\CorpoClinico\Repositories\Contracts\MedicoRepositoryInterface;
use Modules\Shared\Repositories\Eloquent\BaseRepository;

/**
 * @extends BaseRepository<Medico>
 */
class MedicoRepository extends BaseRepository implements MedicoRepositoryInterface
{
    protected function model(): string
    {
        return Medico::class;
    }

    public function paginate(FiltroMedicosData $filtro): LengthAwarePaginator
    {
        return $this->filtrar($this->query(), $filtro)->paginate($this->perPage($filtro->perPage, 25));
    }

    public function paginateSemContexto(FiltroMedicosData $filtro): LengthAwarePaginator
    {
        return $this->filtrar($this->query()->withoutGlobalScopes(), $filtro)->paginate($this->perPage($filtro->perPage, 12));
    }

    public function findSemContexto(string $id): ?Medico
    {
        return $this->query()->withoutGlobalScopes()->with('especialidades')->find($id);
    }

    public function findManySemContexto(array $ids): Collection
    {
        return $this->query()->withoutGlobalScopes()->with('especialidades')->whereIn('id', $ids)->get();
    }

    public function contarActivos(): int
    {
        return $this->query()->withoutGlobalScopes()->where('activo', true)->count();
    }

    public function doUtilizador(string $instituicaoId, string $userId): ?Medico
    {
        return $this->query()->withoutGlobalScopes()->with('especialidades')
            ->where('instituicao_id', $instituicaoId)->where('user_id', $userId)->first();
    }

    public function activosDaInstituicao(string $instituicaoId): Collection
    {
        return $this->query()->withoutGlobalScopes()
            ->with('especialidades')
            ->where('instituicao_id', $instituicaoId)
            ->where('activo', true)
            ->orderBy('nome')
            ->get();
    }

    public function sincronizarEspecialidades(Medico $medico, array $especialidadeIds): void
    {
        $medico->especialidades()->sync($especialidadeIds);
    }

    public function numeroOrdemEmUso(string $instituicaoId, string $numeroOrdem, ?string $exceptoId): bool
    {
        return $this->query()->withoutGlobalScopes()
            ->where('instituicao_id', $instituicaoId)
            ->where('numero_ordem', $numeroOrdem)
            ->when($exceptoId, fn (Builder $q, string $id) => $q->whereKeyNot($id))
            ->exists();
    }

    /**
     * @param  Builder<Medico>  $query
     * @return Builder<Medico>
     */
    private function filtrar(Builder $query, FiltroMedicosData $filtro): Builder
    {
        return $query
            ->with('especialidades')
            ->when($filtro->instituicaoIds !== null, fn (Builder $q) => $q->whereIn('instituicao_id', $filtro->instituicaoIds))
            ->when($filtro->instituicaoId, fn (Builder $q, string $id) => $q->where('instituicao_id', $id))
            ->when($filtro->pesquisa, function (Builder $q, string $pesquisa) {
                $termo = '%'.mb_strtolower($pesquisa).'%';
                $q->where(fn (Builder $w) => $w->whereRaw('lower(nome) like ?', [$termo])->orWhereRaw('lower(coalesce(numero_ordem, \'\')) like ?', [$termo]));
            })
            ->when($filtro->especialidadeId, fn (Builder $q, string $id) => $q->whereHas('especialidades', fn (Builder $e) => $e->whereKey($id)))
            ->when($filtro->unidadeId, fn (Builder $q, string $id) => $q->where('unidade_id', $id))
            ->when($filtro->activo !== null, fn (Builder $q) => $q->where('activo', $filtro->activo))
            ->when($filtro->teleconsulta, fn (Builder $q) => $q->where('aceita_teleconsulta', true))
            ->orderBy('nome');
    }
}
