<?php

namespace Modules\Pacientes\Services;

use Modules\Pacientes\Contracts\DTOs\PacienteSummary;
use Modules\Pacientes\Contracts\PacienteDirectory;
use Modules\Pacientes\Models\Paciente;
use Modules\Pacientes\Repositories\Contracts\PacienteRepositoryInterface;

class PacienteDirectoryService implements PacienteDirectory
{
    public function __construct(private readonly PacienteRepositoryInterface $pacientes) {}

    public function find(string $pacienteId): ?PacienteSummary
    {
        return $this->findMany([$pacienteId])[$pacienteId] ?? null;
    }

    public function findMany(array $ids): array
    {
        return $this->pacientes->findMany(array_values(array_unique($ids)))
            ->mapWithKeys(fn (Paciente $p) => [$p->id => $this->summary($p)])
            ->all();
    }

    public function doUtilizador(string $userId): ?PacienteSummary
    {
        $paciente = $this->pacientes->titularDoUtilizador($userId);

        return $paciente ? $this->find($paciente->id) : null;
    }

    public function idsDaConta(string $userId): array
    {
        return $this->pacientes->daConta($userId)->pluck('id')->values()->all();
    }

    public function idsDaContaComArquivados(string $userId): array
    {
        return $this->pacientes->todasDaConta($userId)->pluck('id')->values()->all();
    }

    public function utilizadorRepresenta(string $userId, string $pacienteId): bool
    {
        return $this->pacientes->daConta($userId)->contains('id', $pacienteId);
    }

    public function conhecidoPelaInstituicao(string $instituicaoId, string $pacienteId): bool
    {
        return $this->pacientes->vinculado($pacienteId, $instituicaoId);
    }

    public function vincularInstituicao(string $pacienteId, string $instituicaoId): void
    {
        $this->pacientes->vincular($pacienteId, $instituicaoId);
    }

    private function summary(Paciente $p): PacienteSummary
    {
        return new PacienteSummary(
            id: $p->id,
            processo: $p->processo,
            nome: $p->nome,
            telefone: $p->telefone ?? $p->titular?->telefone,
            email: $p->email ?? $p->titular?->email,
            contaUserId: $p->user_id ?? $p->titular?->user_id,
        );
    }
}
