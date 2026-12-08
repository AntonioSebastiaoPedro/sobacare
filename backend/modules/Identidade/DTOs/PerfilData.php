<?php

namespace Modules\Identidade\DTOs;

use Modules\Shared\DTOs\Dto;

readonly class PerfilData extends Dto
{
    public function __construct(
        public string $nome,
        public string $email,
        public ?string $telefone,
        public ?string $idioma,
    ) {}
}
