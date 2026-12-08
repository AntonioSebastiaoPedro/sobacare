<?php

namespace Modules\Marcacoes\Repositories\Eloquent;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Marcacoes\DTOs\FiltroMarcacoesData;
use Modules\Marcacoes\Enums\EstadoMarcacao;
use Modules\Marcacoes\Models\Marcacao;
use Modules\Marcacoes\Repositories\Contracts\MarcacaoRepositoryInterface;
use Modules\Shared\Repositories\Eloquent\BaseRepository;

/**
 * @extends BaseRepository<Marcacao>
 */
class MarcacaoRepository extends BaseRepository implements MarcacaoRepositoryInterface
{
    protected function model(): string
    {
        return Marcacao::class;
    }

    public function bloquearAgendaDoMedico(string $medicoId): void
    {
        DB::select('select pg_advisory_xact_lock(hashtext(?))', ["agenda:$medicoId"]);
    }

    public function findSemContexto(string $id): ?Marcacao
    {
        return $this->query()->withoutGlobalScopes()->find($id);
    }

    public function findPorIdempotencia(string $userId, string $chave): ?Marcacao
    {
        return $this->query()->withoutGlobalScopes()->where('marcado_por', $userId)->where('idempotency_key', $chave)->first();
    }

    public function codigoExiste(string $codigo): bool
    {
        return $this->query()->withoutGlobalScopes()->where('codigo', $codigo)->exists();
    }

    public function activasDoMedico(string $medicoId, CarbonImmutable $de, CarbonImmutable $ate): Collection
    {
        return $this->query()->withoutGlobalScopes()
            ->where('medico_id', $medicoId)
            ->whereIn('estado', EstadoMarcacao::activas())
            ->where('inicio', '<', $ate)
            ->where('fim', '>', $de)
            ->get(['id', 'inicio', 'fim']);
    }

    public function paginate(FiltroMarcacoesData $filtro): LengthAwarePaginator
    {
        return $this->query()
            ->when($filtro->pacienteIds !== null, fn (Builder $q) => $q->withoutGlobalScopes()->whereIn('paciente_id', $filtro->pacienteIds))
            ->when($filtro->de, fn (Builder $q, CarbonImmutable $de) => $q->where('inicio', '>=', $de))
            ->when($filtro->ate, fn (Builder $q, CarbonImmutable $ate) => $q->where('inicio', '<=', $ate))
            ->when($filtro->medicoId, fn (Builder $q, string $id) => $q->where('medico_id', $id))
            ->when($filtro->pacienteId, fn (Builder $q, string $id) => $q->where('paciente_id', $id))
            ->when($filtro->unidadeId, fn (Builder $q, string $id) => $q->where('unidade_id', $id))
            ->when($filtro->estados, fn (Builder $q, array $estados) => $q->whereIn('estado', $estados))
            ->orderBy('inicio', $filtro->maisRecentesPrimeiro ? 'desc' : 'asc')
            ->paginate($this->perPage($filtro->perPage, 50));
    }

    public function contagemPorEstado(CarbonImmutable $de, CarbonImmutable $ate, ?string $unidadeId, ?string $medicoId = null): array
    {
        return $this->query()
            ->whereBetween('inicio', [$de, $ate])
            ->when($unidadeId, fn (Builder $q, string $id) => $q->where('unidade_id', $id))
            ->when($medicoId, fn (Builder $q, string $id) => $q->where('medico_id', $id))
            ->selectRaw('estado, count(*) as total')
            ->groupBy('estado')
            ->pluck('total', 'estado')
            ->map(fn ($n) => (int) $n)
            ->all();
    }

    public function ultimasPorPaciente(array $pacienteIds): Collection
    {
        // DISTINCT ON do Postgres: uma linha por paciente, a de início mais recente.
        return $this->query()
            ->whereIn('paciente_id', $pacienteIds)
            ->where('estado', '<>', EstadoMarcacao::Cancelada->value)
            ->select('marcacoes.*')
            ->distinct('paciente_id')
            ->orderBy('paciente_id')
            ->orderByDesc('inicio')
            ->get();
    }

    public function paraLembrete(CarbonImmutable $ate): Collection
    {
        return $this->query()->withoutGlobalScopes()
            ->whereIn('estado', EstadoMarcacao::activas())
            ->whereNull('lembrete_enviado_em')
            ->where('inicio', '>', now())
            ->where('inicio', '<=', $ate)
            ->orderBy('inicio')
            ->limit(500)
            ->get();
    }

    public function dosPacientes(array $pacienteIds): Collection
    {
        return $this->query()->withoutGlobalScopes()->whereIn('paciente_id', $pacienteIds)->orderByDesc('inicio')->get();
    }
}
