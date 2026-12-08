<?php

namespace Modules\Identidade\Contracts\DTOs;

use Modules\Shared\DTOs\Dto;

/** Pedido de criação de conta vindo de outro módulo (ex.: administrador de uma nova instituição). */
readonly class NovoUtilizadorData extends Dto
{
    public function __construct(
        public string $nome,
        public string $email,
        public ?string $telefone,
        /** Sem senha: é gerada uma aleatória e o utilizador define a sua pelo link de recuperação. */
        public ?string $password,
        public string $papel = 'staff',
    ) {}
}
