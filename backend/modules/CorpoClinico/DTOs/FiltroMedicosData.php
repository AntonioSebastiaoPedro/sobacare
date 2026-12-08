<?php

namespace Modules\CorpoClinico\DTOs;

use Modules\Shared\DTOs\Dto;

readonly class FiltroMedicosData extends Dto
{
    public function __construct(
        public ?string $pesquisa = null,
        public ?string $especialidadeId = null,
        public ?string $unidadeId = null,
        public ?bool $activo = null,
        /** @var list<string>|null restringe a estas instituições (pesquisa pública) */
        public ?array $instituicaoIds = null,
        public ?string $instituicaoId = null,
        public ?bool $teleconsulta = null,
        public ?int $perPage = null,
    ) {}
}
