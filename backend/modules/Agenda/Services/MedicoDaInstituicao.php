<?php

namespace Modules\Agenda\Services;

use Modules\CorpoClinico\Contracts\DTOs\MedicoSummary;
use Modules\CorpoClinico\Contracts\MedicoDirectory;
use Modules\Shared\Exceptions\DomainException;
use Modules\Shared\Tenancy\TenantContext;

/** Garante que o médico pertence à instituição do contexto (os médicos vivem no módulo CorpoClinico). */
class MedicoDaInstituicao
{
    public function __construct(
        private readonly MedicoDirectory $medicos,
        private readonly TenantContext $tenant,
    ) {}

    public function obter(string $medicoId): MedicoSummary
    {
        $medico = $this->medicos->find($medicoId);
        if ($medico === null || $medico->instituicaoId !== $this->tenant->requireInstituicaoId()) {
            throw new DomainException('Médico não encontrado.', 404);
        }

        return $medico;
    }
}
