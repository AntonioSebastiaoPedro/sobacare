<?php

namespace Modules\Instituicoes\DTOs;

use Modules\Instituicoes\Enums\PapelMembro;
use Modules\Shared\DTOs\Dto;

readonly class NovoMembroData extends Dto
{
    public function __construct(
        public string $nome,
        public string $email,
        public ?string $telefone,
        public PapelMembro $papel,
        public ?string $unidadeId,
    ) {}
}
