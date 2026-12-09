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

    public function futurasActivasDaInstituicao(string $instituicaoId, CarbonImmutable $de, CarbonImmutable $ate): Collection
    {
        return $this->query()->withoutGlobalScopes()
            ->where('instituicao_id', $instituicaoId)
            ->whereIn('estado', EstadoMarcacao::activas())
            ->where('inicio', '<', $ate)
            ->where('fim', '>', $de)
            ->where('inicio', '>', now())
            ->orderBy('inicio')
            ->get();
    }

    public function futurasActivasDoMedico(string $medicoId, CarbonImmutable $de, CarbonImmutable $ate): Collection
    {
        return $this->query()->withoutGlobalScopes()
            ->where('medico_id', $medicoId)
            ->whereIn('estado', EstadoMarcacao::activas())
            ->where('inicio', '<', $ate)
            ->where('fim', '>', $de)
            ->where('inicio', '>', now())
            ->orderBy('inicio')
            ->get();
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

    public function transferirDePaciente(string $origemId, string $destinoId): int
    {
        return $this->query()->withoutGlobalScopes()->where('paciente_id', $origemId)->update(['paciente_id' => $destinoId]);
    }

    public function pendentesPorComecar(): Collection
    {
        return $this->query()->withoutGlobalScopes()
            ->where('estado', EstadoMarcacao::Pendente->value)
            ->where('inicio', '>', now())
            ->orderBy('created_at')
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

    public function agregados(CarbonImmutable $de, CarbonImmutable $ate, ?string $instituicaoId, string $coluna = 'inicio'): array
    {
        $coluna = $coluna === 'created_at' ? 'created_at' : 'inicio';
        $base = fn () => $this->query()->withoutGlobalScopes()
            ->whereBetween($coluna, [$de, $ate])
            ->when($instituicaoId, fn (Builder $q, string $id) => $q->where('instituicao_id', $id));
        $contar = fn (string $expressao) => $base()
            ->selectRaw("{$expressao} as chave, count(*) as total")
            ->groupByRaw($expressao)
            ->pluck('total', 'chave')
            ->map(fn ($n) => (int) $n)
            ->all();

        $horas = $base()
            ->where('canal', 'portal_utente')
            ->whereNotNull('confirmada_em')
            // Dados importados/incoerentes (confirmação anterior ao pedido) não podem estragar o KPI.
            ->whereColumn('confirmada_em', '>=', 'created_at')
            ->selectRaw('avg(extract(epoch from (confirmada_em - created_at)) / 3600) as horas')
            ->value('horas');

        $porDia = $contar("to_char({$coluna}, 'YYYY-MM-DD')");
        ksort($porDia);

        return [
            'por_estado' => $contar('estado'),
            'por_canal' => $contar('canal'),
            'por_modalidade' => $contar('modalidade'),
            'por_dia' => $porDia,
            'por_especialidade' => $contar('especialidade_id'),
            'por_medico' => $contar('medico_id'),
            'por_instituicao' => $contar('instituicao_id'),
            'horas_ate_confirmacao' => $horas !== null ? round((float) $horas, 1) : null,
        ];
    }

    public function doPeriodo(CarbonImmutable $de, CarbonImmutable $ate, ?string $instituicaoId, int $limite): Collection
    {
        return $this->query()->withoutGlobalScopes()
            ->whereBetween('inicio', [$de, $ate])
            ->when($instituicaoId, fn (Builder $q, string $id) => $q->where('instituicao_id', $id))
            ->orderBy('inicio')
            ->limit($limite)
            ->get();
    }

    public function dosPacientes(array $pacienteIds): Collection
    {
        return $this->query()->withoutGlobalScopes()->whereIn('paciente_id', $pacienteIds)->orderByDesc('inicio')->get();
    }
}
