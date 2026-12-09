<?php

namespace Modules\Auditoria\Services;

use Modules\Auditoria\DTOs\EntradaAuditoria;
use Modules\Identidade\Events\EstadoContaAlterado;
use Modules\Identidade\Events\SessaoIniciada;
use Modules\Identidade\Events\UtenteRegistado;
use Modules\Instituicoes\Contracts\InstituicaoDirectory;
use Modules\Instituicoes\Events\AdesaoSolicitada;
use Modules\Instituicoes\Events\InstituicaoEstadoAlterado;
use Modules\Instituicoes\Events\MembroAdicionado;
use Modules\Marcacoes\Events\MarcacaoCancelada;
use Modules\Marcacoes\Events\MarcacaoConfirmada;
use Modules\Marcacoes\Events\MarcacaoReagendada;
use Modules\Pacientes\Events\FichasFundidas;
use Modules\Pacientes\Events\PacientesImportados;

/** Converte os eventos de domínio dos outros módulos em entradas da trilha de auditoria. */
class TradutorDeEventos
{
    /** @var list<class-string> */
    public const EVENTOS = [
        SessaoIniciada::class, UtenteRegistado::class, EstadoContaAlterado::class,
        AdesaoSolicitada::class, InstituicaoEstadoAlterado::class, MembroAdicionado::class,
        MarcacaoConfirmada::class, MarcacaoCancelada::class, MarcacaoReagendada::class,
        FichasFundidas::class, PacientesImportados::class,
    ];

    public function __construct(private readonly InstituicaoDirectory $instituicoes) {}

    public function traduzir(object $evento, ?string $actorId): ?EntradaAuditoria
    {
        return match (true) {
            $evento instanceof SessaoIniciada => new EntradaAuditoria('sessao.iniciada', 'identidade', "Entrada no portal ({$evento->papel})", $evento->userId),
            $evento instanceof UtenteRegistado => new EntradaAuditoria('conta.registo', 'identidade', "Registo de utente: {$evento->nome}", $evento->userId, alvoTipo: 'utilizador', alvoId: $evento->userId),
            $evento instanceof EstadoContaAlterado => new EntradaAuditoria(
                $evento->activo ? 'conta.activada' : 'conta.desactivada', 'identidade',
                ($evento->activo ? 'Conta activada' : 'Conta desactivada'), $evento->alteradoPor, alvoTipo: 'utilizador', alvoId: $evento->userId,
            ),
            $evento instanceof AdesaoSolicitada => new EntradaAuditoria(
                'instituicao.adesao', 'instituicoes', 'Pedido de adesão: '.$this->nome($evento->instituicaoId),
                $evento->responsavelId, $evento->instituicaoId, 'instituicao', $evento->instituicaoId,
            ),
            $evento instanceof InstituicaoEstadoAlterado => new EntradaAuditoria(
                'instituicao.estado', 'instituicoes', $this->nome($evento->instituicaoId).": {$evento->de} → {$evento->para}",
                $evento->alteradoPor, $evento->instituicaoId, 'instituicao', $evento->instituicaoId, array_filter(['motivo' => $evento->motivo]),
            ),
            $evento instanceof MembroAdicionado => new EntradaAuditoria(
                'equipa.membro', 'instituicoes', "Novo membro da equipa ({$evento->papel}) em ".$this->nome($evento->instituicaoId),
                $actorId, $evento->instituicaoId, 'utilizador', $evento->userId, ['conta_nova' => $evento->contaNova],
            ),
            $evento instanceof MarcacaoConfirmada => new EntradaAuditoria(
                'marcacao.confirmada', 'marcacoes', "Marcação {$evento->marcacao->codigo} confirmada",
                $actorId, $evento->marcacao->instituicaoId, 'marcacao', $evento->marcacao->id,
            ),
            $evento instanceof MarcacaoCancelada => new EntradaAuditoria(
                'marcacao.cancelada', 'marcacoes', "Marcação {$evento->marcacao->codigo} cancelada ({$evento->marcacao->canceladaPor})",
                $actorId, $evento->marcacao->instituicaoId, 'marcacao', $evento->marcacao->id, array_filter(['motivo' => $evento->marcacao->motivoCancelamento]),
            ),
            $evento instanceof MarcacaoReagendada => new EntradaAuditoria(
                'marcacao.reagendada', 'marcacoes', "Marcação {$evento->marcacao->codigo} reagendada",
                $actorId, $evento->marcacao->instituicaoId, 'marcacao', $evento->marcacao->id, ['inicio_anterior' => $evento->inicioAnterior],
            ),
            $evento instanceof FichasFundidas => new EntradaAuditoria(
                'paciente.fundido', 'pacientes', "Fichas fundidas: {$evento->processoOrigem} → {$evento->processoDestino}",
                $evento->fundidoPor !== '' ? $evento->fundidoPor : $actorId, $evento->instituicaoId, 'paciente', $evento->destinoId,
                ['origem_id' => $evento->origemId, 'processo_origem' => $evento->processoOrigem],
            ),
            $evento instanceof PacientesImportados => new EntradaAuditoria(
                'paciente.importacao', 'pacientes', "Importação CSV de pacientes: {$evento->novas} novas, {$evento->ligadas} ligadas",
                $evento->importadoPor !== '' ? $evento->importadoPor : $actorId, $evento->instituicaoId, 'instituicao', $evento->instituicaoId,
                ['novas' => $evento->novas, 'ligadas' => $evento->ligadas],
            ),
            default => null,
        };
    }

    private function nome(string $instituicaoId): string
    {
        return $this->instituicoes->find($instituicaoId)->nome ?? $instituicaoId;
    }
}
