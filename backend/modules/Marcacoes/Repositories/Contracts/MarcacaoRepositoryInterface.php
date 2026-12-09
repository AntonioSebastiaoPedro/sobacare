<?php

namespace Modules\Marcacoes\Repositories\Contracts;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Modules\Marcacoes\DTOs\FiltroMarcacoesData;
use Modules\Marcacoes\Models\Marcacao;
use Modules\Shared\Repositories\Contracts\RepositoryInterface;

/**
 * @extends RepositoryInterface<Marcacao>
 */
interface MarcacaoRepositoryInterface extends RepositoryInterface
{
    /** Serializa as reservas do mesmo médico até ao fim da transacção (pg_advisory_xact_lock). */
    public function bloquearAgendaDoMedico(string $medicoId): void;

    public function findSemContexto(string $id): ?Marcacao;

    public function findPorIdempotencia(string $userId, string $chave): ?Marcacao;

    public function codigoExiste(string $codigo): bool;

    /** @return Collection<int, Marcacao> activas do médico que tocam o intervalo (sem contexto) */
    public function activasDoMedico(string $medicoId, CarbonImmutable $de, CarbonImmutable $ate): Collection;

    /** @return Collection<int, Marcacao> activas do médico, ainda por começar, que tocam o intervalo (sem contexto) */
    public function futurasActivasDoMedico(string $medicoId, CarbonImmutable $de, CarbonImmutable $ate): Collection;

    /** @return Collection<int, Marcacao> activas da instituição, ainda por começar, que tocam o intervalo (sem contexto) */
    public function futurasActivasDaInstituicao(string $instituicaoId, CarbonImmutable $de, CarbonImmutable $ate): Collection;

    /** @return LengthAwarePaginator<int, Marcacao> respeita o contexto quando existe */
    public function paginate(FiltroMarcacoesData $filtro): LengthAwarePaginator;

    /** @return array<string, int> estado => total, na instituição do contexto */
    public function contagemPorEstado(CarbonImmutable $de, CarbonImmutable $ate, ?string $unidadeId, ?string $medicoId = null): array;

    /**
     * Última consulta (passada ou futura mais recente) de cada paciente na instituição do contexto.
     *
     * @param  list<string>  $pacienteIds
     * @return Collection<int, Marcacao>
     */
    public function ultimasPorPaciente(array $pacienteIds): Collection;

    /** @return Collection<int, Marcacao> pendentes que ainda não começaram, de todas as instituições */
    public function pendentesPorComecar(): Collection;

    /** Passa as marcações de um paciente para outro (fusão de fichas); devolve quantas. */
    public function transferirDePaciente(string $origemId, string $destinoId): int;

    /** @return Collection<int, Marcacao> a lembrar: activas a começar até $ate e ainda sem lembrete (sem contexto) */
    public function paraLembrete(CarbonImmutable $ate): Collection;

    /**
     * @param  list<string>  $pacienteIds
     * @return Collection<int, Marcacao>
     */
    public function dosPacientes(array $pacienteIds): Collection;

    /**
     * Agregados do período (sem contexto; filtra pela instituição quando indicada).
     *
     * @return array{por_estado: array<string, int>, por_canal: array<string, int>, por_modalidade: array<string, int>, por_dia: array<string, int>, por_especialidade: array<string, int>, por_medico: array<string, int>, por_instituicao: array<string, int>, horas_ate_confirmacao: float|null}
     */
    public function agregados(CarbonImmutable $de, CarbonImmutable $ate, ?string $instituicaoId, string $coluna = 'inicio'): array;

    /** @return Collection<int, Marcacao> */
    public function doPeriodo(CarbonImmutable $de, CarbonImmutable $ate, ?string $instituicaoId, int $limite): Collection;
}
