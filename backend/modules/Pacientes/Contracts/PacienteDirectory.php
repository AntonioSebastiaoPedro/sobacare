<?php

namespace Modules\Pacientes\Contracts;

use Modules\Pacientes\Contracts\DTOs\PacienteSummary;

/** API pública do módulo Pacientes. */
interface PacienteDirectory
{
    public function find(string $pacienteId): ?PacienteSummary;

    /**
     * @param  list<string>  $ids
     * @return array<string, PacienteSummary>
     */
    public function findMany(array $ids): array;

    /** Ficha do próprio utente (titular) associada à conta. */
    public function doUtilizador(string $userId): ?PacienteSummary;

    /** @return list<string> IDs dos pacientes da conta (o utente e os dependentes) */
    public function idsDaConta(string $userId): array;

    /**
     * Também os dependentes arquivados (removidos da família): o histórico deles continua a ser da conta.
     *
     * @return list<string>
     */
    public function idsDaContaComArquivados(string $userId): array;

    /** O utilizador pode marcar para este paciente (é ele próprio ou um dependente seu). */
    public function utilizadorRepresenta(string $userId, string $pacienteId): bool;

    /** A instituição já tem relação com o paciente (atendido ou registado lá). */
    public function conhecidoPelaInstituicao(string $instituicaoId, string $pacienteId): bool;

    /** Regista que o paciente passou a ter relação com a instituição (idempotente). */
    public function vincularInstituicao(string $pacienteId, string $instituicaoId): void;
}
