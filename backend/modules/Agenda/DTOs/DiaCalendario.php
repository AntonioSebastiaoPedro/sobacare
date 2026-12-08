<?php

namespace Modules\Agenda\DTOs;

use Modules\Shared\DTOs\Dto;

/** Um dia fora do normal no calendário da instituição. */
readonly class DiaCalendario extends Dto
{
    public function __construct(
        public string $data,
        /** Nome do feriado nacional, se for um. */
        public ?string $feriado,
        /** Excepção da instituição: fecha | abre | null. */
        public ?string $excepcao,
        public ?string $motivo,
        /** Resultado: sem vagas neste dia. */
        public bool $fechado,
    ) {}
}
