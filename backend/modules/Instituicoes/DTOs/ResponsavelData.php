<?php

namespace Modules\Instituicoes\DTOs;

use Modules\Shared\DTOs\Dto;

/** Administrador da instituição criado na adesão ou no registo pelo super-admin. */
readonly class ResponsavelData extends Dto
{
    public function __construct(
        public string $nome,
        public string $email,
        public ?string $telefone,
        /** null quando é o super-admin a registar: o responsável recebe um link para definir a senha. */
        public ?string $password,
    ) {}
}
