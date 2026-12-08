<?php

namespace Modules\Agenda\Contracts\DTOs;

use Carbon\CarbonImmutable;
use Modules\Shared\DTOs\Dto;

/** Um horário livre para marcar uma consulta. */
readonly class Vaga extends Dto
{
    public function __construct(
        public string $medicoId,
        public CarbonImmutable $inicio,
        public CarbonImmutable $fim,
        public ?string $unidadeId,
        /** @var list<string> presencial e/ou teleconsulta */
        public array $modalidades,
    ) {}
}
