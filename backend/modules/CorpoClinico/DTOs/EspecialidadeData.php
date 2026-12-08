<?php

namespace Modules\CorpoClinico\DTOs;

use Modules\Shared\DTOs\Dto;

readonly class EspecialidadeData extends Dto
{
    public function __construct(
        public string $nome,
        public string $codigo,
        public ?string $descricao,
        public bool $activa,
    ) {}
}
