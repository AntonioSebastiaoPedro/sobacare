<?php

namespace Modules\Pacientes\Repositories\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Modules\Pacientes\Models\Paciente;
use Modules\Shared\Repositories\Contracts\RepositoryInterface;

/**
 * @extends RepositoryInterface<Paciente>
 */
interface PacienteRepositoryInterface extends RepositoryInterface
{
    public function proximoProcesso(): string;

    public function titularDoUtilizador(string $userId): ?Paciente;

    /** @return Collection<int, Paciente> titular + dependentes da conta */
    public function daConta(string $userId): Collection;

    public function findByBi(string $bi): ?Paciente;

    public function biEmUso(string $bi, ?string $exceptoId): bool;

    /** Dependente da conta (do titular deste utilizador). */
    public function dependenteDaConta(string $userId, string $pacienteId): ?Paciente;

    /**
     * Fichas (incluindo arquivadas) da conta, para a exportação de dados pessoais.
     *
     * @return Collection<int, Paciente>
     */
    public function todasDaConta(string $userId): Collection;

    /** @return LengthAwarePaginator<int, Paciente> pacientes conhecidos pela instituição */
    public function daInstituicao(string $instituicaoId, ?string $pesquisa, ?int $perPage): LengthAwarePaginator;

    /** @return array{total: int, novos_24h: int, com_convenio: int} */
    public function estatisticasDaInstituicao(string $instituicaoId): array;

    public function vinculado(string $pacienteId, string $instituicaoId): bool;

    public function vincular(string $pacienteId, string $instituicaoId): void;

    /** @return list<string> instituições que conhecem o paciente */
    public function instituicoesDe(string $pacienteId): array;

    /**
     * Pares de fichas sem conta, conhecidas pela instituição, que parecem a mesma pessoa: mesmo nome e data de
     * nascimento, ou mesmo telefone (sem B.I. diferentes).
     *
     * @return list<array{a: string, b: string, motivo: string}>
     */
    public function possiveisDuplicados(string $instituicaoId, int $limite): array;

    /**
     * @param  list<string>  $ids
     * @return Collection<int, Paciente> com o titular carregado (contactos dos dependentes); inclui arquivadas
     */
    public function findMany(array $ids): Collection;
}
