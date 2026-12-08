<?php

namespace Modules\Marcacoes\DTOs;

use Carbon\CarbonImmutable;
use Modules\Marcacoes\Enums\Modalidade;
use Modules\Shared\DTOs\Dto;

readonly class NovaEntradaEsperaData extends Dto
{
    public function __construct(
        public string $pacienteId,
        public string $medicoId,
        public string $especialidadeId,
        public Modalidade $modalidade,
        public CarbonImmutable $de,
        public CarbonImmutable $ate,
    ) {}
}
