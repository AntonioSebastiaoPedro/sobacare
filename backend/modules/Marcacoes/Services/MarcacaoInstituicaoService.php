<?php

namespace Modules\Marcacoes\Services;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\LengthAwarePaginator as Paginator;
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
    ) {}

    /** @return LengthAwarePaginator<int, MarcacaoSummary> */
    public function listar(FiltroMarcacoesData $filtro): LengthAwarePaginator
    {
        $pagina = $this->marcacoes->paginate($filtro);

        return new Paginator($this->apresentador->varios(collect($pagina->items())), $pagina->total(), $pagina->perPage(), $pagina->currentPage(), [
            'path' => Paginator::resolveCurrentPath(),
            'query' => Paginator::resolveQueryString(),
        ]);
    }

    /** @return array<string, int> totais do dia por estado (cartões do painel) */
    public function resumoDoDia(CarbonImmutable $dia): array
    {
        $porEstado = $this->marcacoes->contagemPorEstado($dia->startOfDay(), $dia->endOfDay(), $this->tenant->unidadeId());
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

    private function obter(string $id): Marcacao
    {
        /** @var Marcacao */
        return $this->marcacoes->findOrFail($id);
    }
}
