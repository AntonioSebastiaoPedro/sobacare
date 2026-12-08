<?php

namespace Modules\Agenda\DTOs;

use Modules\Agenda\Enums\ModalidadeHorario;
use Modules\Shared\DTOs\Dto;

readonly class HorarioData extends Dto
{
    public function __construct(
        public string $medicoId,
        public ?string $unidadeId,
        public int $diaSemana,
        public string $horaInicio,
        public string $horaFim,
        public int $duracaoSlotMin,
        public ModalidadeHorario $modalidade,
        public ?string $validoDe,
        public ?string $validoAte,
        public bool $activo,
    ) {}
}
