<?php

namespace Modules\Identidade\DTOs;

use Modules\Shared\DTOs\Dto;

readonly class RegistoUtenteData extends Dto
{
    public function __construct(
        public string $nome,
        public string $email,
        public ?string $telefone,
        public string $password,
        public ?string $bi,
        public ?string $dataNascimento,
        public ?string $sexo,
        public string $versaoTermos,
    ) {}
}
