<?php

namespace Modules\Marcacoes\DTOs;

use Carbon\CarbonImmutable;
use Modules\Shared\DTOs\Dto;

readonly class FiltroMarcacoesData extends Dto
{
    public function __construct(
        public ?CarbonImmutable $de = null,
        public ?CarbonImmutable $ate = null,
        public ?string $medicoId = null,
        public ?string $unidadeId = null,
        /** @var list<string>|null */
        public ?array $estados = null,
        /** @var list<string>|null */
        public ?array $pacienteIds = null,
        public bool $maisRecentesPrimeiro = false,
        public ?int $perPage = null,
    ) {}
}
