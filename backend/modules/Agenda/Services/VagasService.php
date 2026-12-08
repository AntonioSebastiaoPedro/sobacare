<?php

namespace Modules\Agenda\Services;

use Modules\Agenda\Contracts\AgendaProvider;
use Modules\Agenda\Contracts\DTOs\Vaga;
use Modules\Agenda\DTOs\PeriodoData;
use Modules\CorpoClinico\Contracts\MedicoDirectory;
use Modules\Instituicoes\Contracts\InstituicaoDirectory;
use Modules\Shared\Exceptions\DomainException;

class VagasService
{
    public function __construct(
        private readonly AgendaProvider $agenda,
        private readonly MedicoDaInstituicao $medicoDaInstituicao,
        private readonly MedicoDirectory $medicos,
        private readonly InstituicaoDirectory $instituicoes,
    ) {}

    /** @return list<Vaga> vagas para os utentes: médico activo de uma instituição activa */
    public function publicas(string $medicoId, PeriodoData $periodo): array
    {
        $medico = $this->medicos->find($medicoId);
        if ($medico === null || ! $medico->activo || ! $this->instituicoes->isActiva($medico->instituicaoId)) {
            throw new DomainException('Médico não encontrado.', 404);
        }
        if ($periodo->modalidade === 'teleconsulta' && ! $medico->aceitaTeleconsulta) {
            return [];
        }

        return $this->agenda->vagas($medico->id, $periodo->de, $periodo->ate, $periodo->modalidade);
    }

    /** @return list<Vaga> vagas vistas pela recepção (médico da instituição do contexto) */
    public function daInstituicao(string $medicoId, PeriodoData $periodo): array
    {
        $medico = $this->medicoDaInstituicao->obter($medicoId);

        return $this->agenda->vagas($medico->id, $periodo->de, $periodo->ate, $periodo->modalidade);
    }
}
