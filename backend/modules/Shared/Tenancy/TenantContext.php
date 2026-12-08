<?php

namespace Modules\Shared\Tenancy;

use Modules\Shared\Exceptions\DomainException;

/**
 * Instituição (tenant) e unidade do pedido actual. Os modelos com BelongsToInstituicao
 * só vêem os registos desta instituição enquanto ela estiver definida.
 */
class TenantContext
{
    private ?string $instituicaoId = null;

    private ?string $unidadeId = null;

    /** Papel do utilizador nesta instituição (admin_instituicao, recepcionista, medico). */
    private ?string $papel = null;

    private ?string $userId = null;

    public function set(string $instituicaoId, ?string $unidadeId = null, ?string $papel = null, ?string $userId = null): void
    {
        $this->instituicaoId = $instituicaoId;
        $this->unidadeId = $unidadeId;
        $this->papel = $papel;
        $this->userId = $userId;
    }

    public function clear(): void
    {
        $this->instituicaoId = $this->unidadeId = $this->papel = $this->userId = null;
    }

    /** Utilizador do pedido (membro da equipa). */
    public function userId(): ?string
    {
        return $this->userId;
    }

    public function has(): bool
    {
        return $this->instituicaoId !== null;
    }

    public function instituicaoId(): ?string
    {
        return $this->instituicaoId;
    }

    public function requireInstituicaoId(): string
    {
        return $this->instituicaoId ?? throw new DomainException('Nenhuma instituição seleccionada.', 403);
    }

    public function unidadeId(): ?string
    {
        return $this->unidadeId;
    }

    public function papel(): ?string
    {
        return $this->papel;
    }

    public function papelIn(string ...$papeis): bool
    {
        return in_array($this->papel, $papeis, true);
    }
}
