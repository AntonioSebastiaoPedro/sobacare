<?php

namespace Modules\Identidade\DTOs;

use Modules\Shared\DTOs\Dto;

readonly class FiltroUtilizadoresData extends Dto
{
    public function __construct(
        public ?string $pesquisa = null,
        public ?string $papel = null,
        public ?bool $activo = null,
        public ?int $perPage = null,
    ) {}
}
