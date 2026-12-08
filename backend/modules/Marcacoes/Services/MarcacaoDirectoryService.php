<?php

namespace Modules\Marcacoes\Services;

use Modules\Marcacoes\Contracts\DTOs\MarcacaoSummary;
use Modules\Marcacoes\Contracts\MarcacaoDirectory;
use Modules\Marcacoes\Repositories\Contracts\MarcacaoRepositoryInterface;

class MarcacaoDirectoryService implements MarcacaoDirectory
{
    public function __construct(
        private readonly MarcacaoRepositoryInterface $marcacoes,
        private readonly MarcacaoApresentador $apresentador,
    ) {}

    public function find(string $marcacaoId): ?MarcacaoSummary
    {
        $marcacao = $this->marcacoes->findSemContexto($marcacaoId);

        return $marcacao ? $this->apresentador->um($marcacao) : null;
    }

    public function dosPacientes(array $pacienteIds): array
    {
        return $this->apresentador->varios($this->marcacoes->dosPacientes($pacienteIds));
    }
}
