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

/** Marcações vistas e geridas pelo utente (para si e para os dependentes). */
class MarcacaoUtenteService
{
    public function __construct(
        private readonly MarcacaoRepositoryInterface $marcacoes,
        private readonly CicloMarcacaoService $ciclo,
        private readonly MarcacaoApresentador $apresentador,
        private readonly PacienteDirectory $pacientes,
    ) {}

    /**
     * @param  'proximas'|'passadas'|'canceladas'  $tipo
     * @return LengthAwarePaginator<int, MarcacaoSummary>
     */
    public function listar(string $userId, string $tipo, ?int $perPage): LengthAwarePaginator
    {
        // Inclui os dependentes arquivados: o histórico (e as consultas que ainda tenham) continuam visíveis.
        $ids = $this->pacientes->idsDaContaComArquivados($userId);
        $agora = CarbonImmutable::now();

        $filtro = match ($tipo) {
            'proximas' => new FiltroMarcacoesData(de: $agora, estados: EstadoMarcacao::activas(), pacienteIds: $ids, perPage: $perPage),
            'passadas' => new FiltroMarcacoesData(ate: $agora, estados: [EstadoMarcacao::Concluida->value, EstadoMarcacao::Faltou->value, ...EstadoMarcacao::activas()], pacienteIds: $ids, maisRecentesPrimeiro: true, perPage: $perPage),
            'canceladas' => new FiltroMarcacoesData(estados: [EstadoMarcacao::Cancelada->value], pacienteIds: $ids, maisRecentesPrimeiro: true, perPage: $perPage),
        };

        $pagina = $this->marcacoes->paginate($filtro);

        return new Paginator($this->apresentador->varios(collect($pagina->items())), $pagina->total(), $pagina->perPage(), $pagina->currentPage(), [
            'path' => Paginator::resolveCurrentPath(),
            'query' => Paginator::resolveQueryString(),
        ]);
    }

    /** @return array<string, int> */
    public function resumo(string $userId): array
    {
        $proximas = $this->listar($userId, 'proximas', 1)->total();
        $passadas = $this->listar($userId, 'passadas', 1)->total();

        return ['proximas' => $proximas, 'total' => $proximas + $passadas, 'canceladas' => $this->listar($userId, 'canceladas', 1)->total()];
    }

    public function mostrar(string $userId, string $id): MarcacaoSummary
    {
        return $this->apresentador->um($this->daConta($userId, $id));
    }

    public function marcar(string $userId, NovaMarcacaoData $dados): MarcacaoSummary
    {
        if (! $this->pacientes->utilizadorRepresenta($userId, $dados->pacienteId)) {
            throw new DomainException('Só pode marcar consultas para si ou para os seus dependentes.', 403);
        }

        return $this->apresentador->um($this->ciclo->marcar($dados, Canal::PortalUtente, $userId));
    }

    public function cancelar(string $userId, string $id, ?string $motivo): MarcacaoSummary
    {
        $marcacao = $this->daConta($userId, $id);
        $this->dentroDoPrazo($marcacao, 'cancelar');

        return $this->apresentador->um($this->ciclo->cancelar($marcacao, 'utente', $motivo));
    }

    public function reagendar(string $userId, string $id, CarbonImmutable $inicio): MarcacaoSummary
    {
        // Reagendar cria uma nova marcação: só para fichas activas (não para dependentes arquivados).
        $marcacao = $this->daConta($userId, $id, incluirArquivados: false);
        $this->dentroDoPrazo($marcacao, 'reagendar');

        return $this->apresentador->um($this->ciclo->reagendar($marcacao, $inicio, 'utente', $userId, Canal::PortalUtente));
    }

    /** O utente pode cancelar/reagendar até X horas antes; depois disso tem de contactar a instituição. */
    private function dentroDoPrazo(Marcacao $marcacao, string $accao): void
    {
        $horas = (int) config('sobacare.marcacoes.prazo_alteracao_horas', 2);
        if ($marcacao->inicio->lessThan(now()->addHours($horas))) {
            throw new DomainException("Já não é possível {$accao} pelo portal (menos de {$horas}h para a consulta). Contacte a instituição.", 422, 'FORA_DO_PRAZO');
        }
    }

    private function daConta(string $userId, string $id, bool $incluirArquivados = true): Marcacao
    {
        $marcacao = $this->marcacoes->findSemContexto($id);
        $daConta = $marcacao !== null && ($incluirArquivados
            ? in_array($marcacao->paciente_id, $this->pacientes->idsDaContaComArquivados($userId), true)
            : $this->pacientes->utilizadorRepresenta($userId, $marcacao->paciente_id));
        if ($marcacao === null || ! $daConta) {
            throw new DomainException('Marcação não encontrada.', 404);
        }

        return $marcacao;
    }
}
