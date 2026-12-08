<?php

namespace Modules\Marcacoes\Services;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Agenda\Contracts\AgendaProvider;
use Modules\CorpoClinico\Contracts\DTOs\MedicoSummary;
use Modules\CorpoClinico\Contracts\MedicoDirectory;
use Modules\Instituicoes\Contracts\InstituicaoDirectory;
use Modules\Marcacoes\DTOs\NovaMarcacaoData;
use Modules\Marcacoes\Enums\Canal;
use Modules\Marcacoes\Enums\EstadoMarcacao;
use Modules\Marcacoes\Enums\Modalidade;
use Modules\Marcacoes\Models\Marcacao;
use Modules\Marcacoes\Repositories\Contracts\MarcacaoRepositoryInterface;
use Modules\Pacientes\Contracts\PacienteDirectory;
use Modules\Shared\Exceptions\DomainException;

/**
 * Reserva de um horário (secção 8.3 do modelo de negócio: sem marcações duplicadas).
 *
 * 1. Valida médico, especialidade e modalidade pelos contratos dos outros módulos.
 * 2. Numa transacção, bloqueia a agenda do médico (lock consultivo do Postgres) e confirma na Agenda que a
 *    vaga continua livre: dois pedidos para o mesmo médico são atendidos um de cada vez.
 * 3. O índice único parcial (medico_id, inicio) é a última garantia; uma violação vira 409.
 * 4. A mesma Idempotency-Key do mesmo utilizador devolve a marcação já criada (duplo clique, rede lenta).
 */
class ReservaService
{
    public function __construct(
        private readonly MarcacaoRepositoryInterface $marcacoes,
        private readonly AgendaProvider $agenda,
        private readonly MedicoDirectory $medicos,
        private readonly InstituicaoDirectory $instituicoes,
        private readonly PacienteDirectory $pacientes,
    ) {}

    /** @return array{0: Marcacao, 1: bool} a marcação e se foi criada agora (false = pedido repetido) */
    public function reservar(NovaMarcacaoData $dados, Canal $canal, ?string $marcadoPor, ?string $instituicaoExigida = null, ?string $reagendadaDe = null): array
    {
        if ($marcadoPor && $dados->idempotencyKey && ($existente = $this->marcacoes->findPorIdempotencia($marcadoPor, $dados->idempotencyKey))) {
            return [$existente, false];
        }

        $medico = $this->validarMedico($dados, $instituicaoExigida);
        // A recepção marca já confirmado; o portal fica pendente até a instituição confirmar, salvo se ela
        // tiver escolhido a confirmação automática.
        $confirmada = $canal === Canal::Recepcao || (bool) $this->instituicoes->find($medico->instituicaoId)?->confirmacaoAutomatica;

        try {
            $marcacao = DB::transaction(function () use ($dados, $canal, $marcadoPor, $medico, $reagendadaDe, $confirmada) {
                $this->marcacoes->bloquearAgendaDoMedico($medico->id);

                $vaga = $this->agenda->vagaEm($medico->id, $dados->inicio, $dados->modalidade->value)
                    ?? throw new DomainException('Este horário já não está disponível. Escolha outra vaga.', 409, 'VAGA_INDISPONIVEL');

                /** @var Marcacao $marcacao */
                $marcacao = $this->marcacoes->create([
                    'codigo' => $this->novoCodigo(),
                    'instituicao_id' => $medico->instituicaoId,
                    'unidade_id' => $dados->modalidade === Modalidade::Teleconsulta ? null : $vaga->unidadeId,
                    'medico_id' => $medico->id,
                    'especialidade_id' => $dados->especialidadeId,
                    'paciente_id' => $dados->pacienteId,
                    'marcado_por' => $marcadoPor,
                    'canal' => $canal,
                    'inicio' => $vaga->inicio,
                    'fim' => $vaga->fim,
                    'modalidade' => $dados->modalidade,
                    'estado' => $confirmada ? EstadoMarcacao::Confirmada : EstadoMarcacao::Pendente,
                    'confirmada_em' => $confirmada ? now() : null,
                    'observacoes' => $dados->observacoes,
                    'reagendada_de_id' => $reagendadaDe,
                    'idempotency_key' => $dados->idempotencyKey,
                ]);

                $this->pacientes->vincularInstituicao($dados->pacienteId, $medico->instituicaoId);

                return $marcacao;
            });
        } catch (UniqueConstraintViolationException) {
            throw new DomainException('Este horário acabou de ser ocupado. Escolha outra vaga.', 409, 'VAGA_INDISPONIVEL');
        }

        return [$marcacao, true];
    }

    private function validarMedico(NovaMarcacaoData $dados, ?string $instituicaoExigida): MedicoSummary
    {
        $medico = $this->medicos->find($dados->medicoId);
        if ($medico === null || ! $medico->activo || ($instituicaoExigida && $medico->instituicaoId !== $instituicaoExigida)) {
            throw new DomainException('Médico não encontrado.', 404);
        }
        if (! $this->instituicoes->isActiva($medico->instituicaoId)) {
            throw new DomainException('Esta instituição não está a aceitar marcações.', 422);
        }
        if (! $medico->atende($dados->especialidadeId)) {
            throw new DomainException('O médico não atende esta especialidade.');
        }
        $oferta = $this->medicos->oferta($medico->instituicaoId, $dados->especialidadeId);
        if ($oferta === null || ! $oferta->activa) {
            throw new DomainException('Esta especialidade não está disponível para marcação nesta instituição.');
        }
        if ($dados->modalidade === Modalidade::Teleconsulta && ! $medico->aceitaTeleconsulta) {
            throw new DomainException('Este médico não faz teleconsultas.');
        }

        return $medico;
    }

    private function novoCodigo(): string
    {
        do {
            $codigo = 'MC-'.Str::upper(Str::random(6));
        } while ($this->marcacoes->codigoExiste($codigo));

        return $codigo;
    }
}
