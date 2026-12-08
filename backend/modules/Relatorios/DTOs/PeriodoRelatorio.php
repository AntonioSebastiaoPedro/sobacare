<?php

namespace Modules\Relatorios\DTOs;

use Carbon\CarbonImmutable;
use Modules\Shared\DTOs\Dto;

readonly class PeriodoRelatorio extends Dto
{
    public function __construct(
        public CarbonImmutable $de,
        public CarbonImmutable $ate,
    ) {}
}
