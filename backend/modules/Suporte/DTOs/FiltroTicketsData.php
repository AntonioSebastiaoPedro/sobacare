<?php

namespace Modules\Suporte\DTOs;

use Modules\Shared\DTOs\Dto;

readonly class FiltroTicketsData extends Dto
{
    public function __construct(
        public ?string $autorId = null,
        public ?string $estado = null,
        public ?string $pesquisa = null,
        public ?int $perPage = null,
    ) {}
}
