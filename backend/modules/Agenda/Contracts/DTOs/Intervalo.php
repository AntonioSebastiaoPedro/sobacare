<?php

namespace Modules\Agenda\Contracts\DTOs;

use Carbon\CarbonImmutable;
use Modules\Shared\DTOs\Dto;

readonly class Intervalo extends Dto
{
    public function __construct(
        public CarbonImmutable $inicio,
        public CarbonImmutable $fim,
    ) {}

    public function sobrepoe(CarbonImmutable $inicio, CarbonImmutable $fim): bool
    {
        return $inicio < $this->fim && $fim > $this->inicio;
    }
}
