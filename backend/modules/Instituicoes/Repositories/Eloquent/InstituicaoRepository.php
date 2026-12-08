<?php

namespace Modules\Instituicoes\Repositories\Eloquent;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\Instituicoes\DTOs\FiltroInstituicoesData;
use Modules\Instituicoes\Enums\EstadoInstituicao;
use Modules\Instituicoes\Models\Instituicao;
use Modules\Instituicoes\Repositories\Contracts\InstituicaoRepositoryInterface;
use Modules\Shared\Repositories\Eloquent\BaseRepository;

/**
 * @extends BaseRepository<Instituicao>
 */
class InstituicaoRepository extends BaseRepository implements InstituicaoRepositoryInterface
{
    protected function model(): string
    {
        return Instituicao::class;
    }

    public function slugExists(string $slug): bool
    {
        return $this->query()->withTrashed()->where('slug', $slug)->exists();
    }

    public function findBySlug(string $slug): ?Instituicao
    {
        return $this->query()->where('slug', $slug)->first();
    }

    public function findActivaBySlug(string $slug): ?Instituicao
    {
        return $this->query()
            ->where('slug', $slug)
            ->where('estado', EstadoInstituicao::Activa)
            ->with(['unidades' => fn ($q) => $q->withoutGlobalScopes()->where('activa', true)->orderByDesc('principal')->orderBy('nome')])
            ->first();
    }

    public function paginate(FiltroInstituicoesData $filtro): LengthAwarePaginator
    {
        return $this->filtrar($filtro)
            ->withCount(['unidades' => fn ($q) => $q->withoutGlobalScopes()])
            ->latest()
            ->paginate($this->perPage($filtro->perPage));
    }

    public function paginateActivas(FiltroInstituicoesData $filtro): LengthAwarePaginator
    {
        return $this->filtrar($filtro)
            ->where('estado', EstadoInstituicao::Activa)
            ->orderBy('nome')
            ->paginate($this->perPage($filtro->perPage, 12));
    }

    public function idsActivas(?string $provincia): array
    {
        return $this->query()
            ->where('estado', EstadoInstituicao::Activa)
            ->when($provincia, fn (Builder $q, string $v) => $q->where('provincia', $v))
            ->pluck('id')
            ->all();
    }

    public function contagemActivasPor(string $coluna): array
    {
        abort_unless(in_array($coluna, ['plano', 'modo_conectividade'], true), 500);

        return $this->query()
            ->where('estado', EstadoInstituicao::Activa)
            ->selectRaw("{$coluna} as chave, count(*) as total")
            ->groupBy($coluna)
            ->pluck('total', 'chave')
            ->map(fn ($n) => (int) $n)
            ->all();
    }

    public function criadasDesde(CarbonImmutable $desde): int
    {
        return $this->query()->where('created_at', '>=', $desde)->count();
    }

    public function todas(): Collection
    {
        return $this->query()->orderBy('nome')->get();
    }

    public function contagemPorEstado(): array
    {
        return $this->query()
            ->selectRaw('estado, count(*) as total')
            ->groupBy('estado')
            ->pluck('total', 'estado')
            ->map(fn ($total) => (int) $total)
            ->all();
    }

    public function findMany(array $ids): Collection
    {
        return $this->query()->whereIn('id', $ids)->get();
    }

    /** @return Builder<Instituicao> */
    private function filtrar(FiltroInstituicoesData $filtro): Builder
    {
        return $this->query()
            ->when($filtro->pesquisa, function (Builder $query, string $pesquisa) {
                $termo = '%'.mb_strtolower($pesquisa).'%';
                $query->where(fn (Builder $q) => $q
                    ->whereRaw('lower(nome) like ?', [$termo])
                    ->orWhereRaw('lower(coalesce(municipio, \'\')) like ?', [$termo]));
            })
            ->when($filtro->estado, fn (Builder $q, string $v) => $q->where('estado', $v))
            ->when($filtro->plano, fn (Builder $q, string $v) => $q->where('plano', $v))
            ->when($filtro->modo, fn (Builder $q, string $v) => $q->where('modo_conectividade', $v))
            ->when($filtro->tipo, fn (Builder $q, string $v) => $q->where('tipo', $v))
            ->when($filtro->provincia, fn (Builder $q, string $v) => $q->where('provincia', $v));
    }
}
