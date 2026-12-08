<?php

namespace Modules\Marcacoes\Services;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\LengthAwarePaginator as Paginator;
use Modules\CorpoClinico\Contracts\MedicoDirectory;
use Modules\Marcacoes\Contracts\DTOs\MarcacaoSummary;
use Modules\Marcacoes\DTOs\FiltroMarcacoesData;
use Modules\Marcacoes\DTOs\NovaMarcacaoData;
use Modules\Marcacoes\Enums\Canal;
use Modules\Marcacoes\Enums\EstadoMarcacao;
use Modules\Marcacoes\Models\Marcacao;
use Modules\Marcacoes\Repositories\Contracts\MarcacaoRepositoryInterface;
use Modules\Pacientes\Contracts\PacienteDirectory;
use Modules\Shared\Exceptions\DomainException;
use Modules\Shared\Tenancy\TenantContext;

/** Marcações da instituição do contexto (recepção e administração). */
class MarcacaoInstituicaoService
{
    public function __construct(
        private readonly MarcacaoRepositoryInterface $marcacoes,
        private readonly CicloMarcacaoService $ciclo,
        private readonly MarcacaoApresentador $apresentador,
        private readonly PacienteDirectory $pacientes,
        private readonly TenantContext $tenant,
        private readonly MedicoDirectory $medicos,
    ) {}

    /** @return LengthAwarePaginator<int, MarcacaoSummary> */
    public function listar(FiltroMarcacoesData $filtro): LengthAwarePaginator
    {
        $medicoId = $this->medicoDoContexto();
        $pagina = $this->marcacoes->paginate($medicoId ? $filtro->soDoMedico($medicoId) : $filtro);

        return new Paginator($this->apresentador->varios(collect($pagina->items())), $pagina->total(), $pagina->perPage(), $pagina->currentPage(), [
            'path' => Paginator::resolveCurrentPath(),
            'query' => Paginator::resolveQueryString(),
        ]);
    }

    /** @return array<string, int> totais do dia por estado (cartões do painel) */
    public function resumoDoDia(CarbonImmutable $dia): array
    {
        $porEstado = $this->marcacoes->contagemPorEstado($dia->startOfDay(), $dia->endOfDay(), $this->tenant->unidadeId(), $this->medicoDoContexto());
        $resumo = ['total' => array_sum($porEstado)];
        foreach (EstadoMarcacao::cases() as $estado) {
            $resumo[$estado->value] = $porEstado[$estado->value] ?? 0;
        }

        return $resumo;
    }

    public function mostrar(string $id): MarcacaoSummary
    {
        return $this->apresentador->um($this->obter($id));
    }

    /** Marcação pela recepção (telefone/balcão): já confirmada; o paciente tem de ser conhecido da instituição. */
    public function marcar(NovaMarcacaoData $dados, string $userId): MarcacaoSummary
    {
        $instituicaoId = $this->tenant->requireInstituicaoId();
        if (! $this->pacientes->conhecidoPelaInstituicao($instituicaoId, $dados->pacienteId)) {
            throw new DomainException('Paciente não encontrado no registo da instituição. Registe-o primeiro.', 404);
        }

        return $this->apresentador->um($this->ciclo->marcar($dados, Canal::Recepcao, $userId, $instituicaoId));
    }

    public function confirmar(string $id): MarcacaoSummary
    {
        return $this->apresentador->um($this->ciclo->confirmar($this->obter($id)));
    }

    public function cancelar(string $id, string $motivo): MarcacaoSummary
    {
        return $this->apresentador->um($this->ciclo->cancelar($this->obter($id), 'instituicao', $motivo));
    }

    public function reagendar(string $id, CarbonImmutable $inicio, string $userId): MarcacaoSummary
    {
        return $this->apresentador->um($this->ciclo->reagendar($this->obter($id), $inicio, 'instituicao', $userId, Canal::Recepcao));
    }

    public function fechar(string $id, EstadoMarcacao $resultado): MarcacaoSummary
    {
        return $this->apresentador->um($this->ciclo->fechar($this->obter($id), $resultado));
    }

    /**
     * Última consulta de cada paciente (coluna "Últ. consulta" do registo central).
     *
     * @param  list<string>  $pacienteIds
     * @return array<string, MarcacaoSummary>
     */
    public function ultimasPorPaciente(array $pacienteIds): array
    {
        $ultimas = $this->apresentador->varios($this->marcacoes->ultimasPorPaciente(array_values(array_unique($pacienteIds))));

        return array_column(array_map(fn (MarcacaoSummary $m) => ['k' => $m->pacienteId, 'v' => $m], $ultimas), 'v', 'k');
    }

    private function obter(string $id): Marcacao
    {
        /** @var Marcacao $marcacao */
        $marcacao = $this->marcacoes->findOrFail($id);
        $medicoId = $this->medicoDoContexto();
        if ($medicoId !== null && $marcacao->medico_id !== $medicoId) {
            throw new DomainException('Marcação não encontrada.', 404);
        }

        return $marcacao;
    }

    /** Quem entra com o papel "medico" só vê e gere as consultas do seu médico. */
    private function medicoDoContexto(): ?string
    {
        if (! $this->tenant->papelIn('medico')) {
            return null;
        }

        $medico = $this->medicos->doUtilizador($this->tenant->requireInstituicaoId(), (string) $this->tenant->userId());
        if ($medico === null) {
            throw new DomainException('A sua conta ainda não está associada a um médico desta instituição.', 403, 'SEM_MEDICO');
        }

        return $medico->id;
    }
}
