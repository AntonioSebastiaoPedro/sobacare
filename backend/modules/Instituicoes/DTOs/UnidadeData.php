<?php

namespace Modules\Instituicoes\DTOs;

use Modules\Shared\DTOs\Dto;

readonly class UnidadeData extends Dto
{
    public function __construct(
        public string $nome,
        public string $provincia,
        public ?string $municipio,
        public ?string $endereco,
        public ?string $telefone,
        public bool $principal,
        public bool $activa,
    ) {}
}
