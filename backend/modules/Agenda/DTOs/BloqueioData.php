<?php

namespace Modules\Agenda\DTOs;

use Carbon\CarbonImmutable;
use Modules\Shared\DTOs\Dto;

readonly class BloqueioData extends Dto
{
    public function __construct(
        public string $medicoId,
        public CarbonImmutable $inicio,
        public CarbonImmutable $fim,
        public ?string $motivo,
    ) {}
}
