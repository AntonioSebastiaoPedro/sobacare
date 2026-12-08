<?php

namespace Modules\Marcacoes\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Modules\Marcacoes\DTOs\NovaMarcacaoData;
use Modules\Marcacoes\Enums\Canal;
use Modules\Marcacoes\Enums\EstadoMarcacao;
use Modules\Marcacoes\Events\MarcacaoCancelada;
use Modules\Marcacoes\Events\MarcacaoConcluida;
use Modules\Marcacoes\Events\MarcacaoConfirmada;
use Modules\Marcacoes\Events\MarcacaoCriada;
use Modules\Marcacoes\Events\MarcacaoReagendada;
use Modules\Marcacoes\Models\Marcacao;
use Modules\Marcacoes\Repositories\Contracts\MarcacaoRepositoryInterface;
use Modules\Shared\Exceptions\DomainException;

/**
 * Ciclo de vida de uma marcação (comum aos portais): criar, confirmar, cancelar, reagendar, concluir.
 * Cada passo dispara o seu evento de domínio depois de gravado (notificações, tempo real, auditoria).
 */
class CicloMarcacaoService
{
    public function __construct(
        private readonly MarcacaoRepositoryInterface $marcacoes,
        private readonly ReservaService $reservas,
        private readonly MarcacaoApresentador $apresentador,
    ) {}

    public function marcar(NovaMarcacaoData $dados, Canal $canal, ?string $marcadoPor, ?string $instituicaoExigida = null): Marcacao
    {
        [$marcacao, $nova] = $this->reservas->reservar($dados, $canal, $marcadoPor, $instituicaoExigida);
        if ($nova) {
            MarcacaoCriada::dispatch($this->apresentador->um($marcacao));
        }

        return $marcacao;
    }

    public function confirmar(Marcacao $marcacao): Marcacao
    {
        $this->exigirEstado($marcacao, [EstadoMarcacao::Pendente], 'Só marcações pendentes podem ser confirmadas.');

        $marcacao = $this->gravar($marcacao, ['estado' => EstadoMarcacao::Confirmada, 'confirmada_em' => now()]);
        MarcacaoConfirmada::dispatch($this->apresentador->um($marcacao));

        return $marcacao;
    }

    public function cancelar(Marcacao $marcacao, string $por, ?string $motivo): Marcacao
    {
        $this->exigirEstado($marcacao, [EstadoMarcacao::Pendente, EstadoMarcacao::Confirmada], 'Esta marcação já não pode ser cancelada.');

        $marcacao = $this->gravar($marcacao, [
            'estado' => EstadoMarcacao::Cancelada,
            'cancelada_em' => now(),
            'cancelada_por' => $por,
            'motivo_cancelamento' => $motivo,
        ]);
        MarcacaoCancelada::dispatch($this->apresentador->um($marcacao));

        return $marcacao;
    }

    /** Novo horário com o mesmo médico e especialidade; a marcação anterior fica cancelada ("Reagendada"). */
    public function reagendar(Marcacao $anterior, CarbonImmutable $inicio, string $por, ?string $marcadoPor, Canal $canal): Marcacao
    {
        $this->exigirEstado($anterior, [EstadoMarcacao::Pendente, EstadoMarcacao::Confirmada], 'Esta marcação já não pode ser reagendada.');

        $nova = DB::transaction(function () use ($anterior, $inicio, $por, $marcadoPor, $canal) {
            [$nova] = $this->reservas->reservar(new NovaMarcacaoData(
                pacienteId: $anterior->paciente_id,
                medicoId: $anterior->medico_id,
                especialidadeId: $anterior->especialidade_id,
                inicio: $inicio,
                modalidade: $anterior->modalidade,
                observacoes: $anterior->observacoes,
                idempotencyKey: null,
            ), $canal, $marcadoPor, $anterior->instituicao_id, $anterior->id);

            $this->marcacoes->update($anterior, [
                'estado' => EstadoMarcacao::Cancelada,
                'cancelada_em' => now(),
                'cancelada_por' => $por,
                'motivo_cancelamento' => 'Reagendada para '.$nova->inicio->format('d/m/Y H:i'),
            ]);

            return $nova;
        });

        MarcacaoReagendada::dispatch($this->apresentador->um($nova), $anterior->inicio->toIso8601String());

        return $nova;
    }

    /** Fecho depois da hora da consulta: realizada (concluida) ou falta. */
    public function fechar(Marcacao $marcacao, EstadoMarcacao $resultado): Marcacao
    {
        $this->exigirEstado($marcacao, [EstadoMarcacao::Confirmada, EstadoMarcacao::Pendente], 'Esta marcação já está fechada.');
        if ($marcacao->inicio->isFuture()) {
            throw new DomainException('Só pode fechar a consulta depois da hora marcada.');
        }

        $marcacao = $this->gravar($marcacao, ['estado' => $resultado]);
        MarcacaoConcluida::dispatch($this->apresentador->um($marcacao));

        return $marcacao;
    }

    /** @param list<EstadoMarcacao> $permitidos */
    private function exigirEstado(Marcacao $marcacao, array $permitidos, string $mensagem): void
    {
        if (! in_array($marcacao->estado, $permitidos, true)) {
            throw new DomainException($mensagem, 409, 'ESTADO_INVALIDO');
        }
    }

    /** @param array<string, mixed> $alteracoes */
    private function gravar(Marcacao $marcacao, array $alteracoes): Marcacao
    {
        /** @var Marcacao */
        return $this->marcacoes->update($marcacao, $alteracoes);
    }
}
