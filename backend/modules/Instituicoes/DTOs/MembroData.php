<?php

namespace Modules\Instituicoes\DTOs;

use Modules\Instituicoes\Enums\PapelMembro;
use Modules\Shared\DTOs\Dto;

readonly class MembroData extends Dto
{
    public function __construct(
        public PapelMembro $papel,
        public ?string $unidadeId,
        public bool $activo,
    ) {}
}
