<?php

namespace Modules\Marcacoes\DTOs;

use Carbon\CarbonImmutable;
use Modules\Marcacoes\Enums\Modalidade;
use Modules\Shared\DTOs\Dto;

readonly class NovaMarcacaoData extends Dto
{
    public function __construct(
        public string $pacienteId,
        public string $medicoId,
        public string $especialidadeId,
        public CarbonImmutable $inicio,
        public Modalidade $modalidade,
        public ?string $observacoes,
        public ?string $idempotencyKey,
    ) {}
}
