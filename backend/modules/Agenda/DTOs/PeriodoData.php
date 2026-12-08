<?php

namespace Modules\Agenda\DTOs;

use Carbon\CarbonImmutable;
use Modules\Shared\DTOs\Dto;

readonly class PeriodoData extends Dto
{
    public function __construct(
        public CarbonImmutable $de,
        public CarbonImmutable $ate,
        public ?string $modalidade,
    ) {}
}
