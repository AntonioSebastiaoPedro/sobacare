<?php

namespace Modules\Agenda\DTOs;

use Carbon\CarbonImmutable;
use Modules\Shared\DTOs\Dto;

readonly class ExcepcaoCalendarioData extends Dto
{
    public function __construct(
        public CarbonImmutable $data,
        /** fecha | abre */
        public string $tipo,
        public ?string $motivo,
    ) {}
}
