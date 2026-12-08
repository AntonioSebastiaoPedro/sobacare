<?php

namespace Modules\Pacientes\Contracts\DTOs;

use Modules\Shared\DTOs\Dto;

/** O que os outros módulos podem saber de um paciente (marcações, notificações). */
readonly class PacienteSummary extends Dto
{
    public function __construct(
        public string $id,
        public string $processo,
        public string $nome,
        public ?string $telefone,
        public ?string $email,
        /** Conta que recebe as notificações: a do próprio paciente ou a do titular (dependentes). */
        public ?string $contaUserId,
    ) {}
}
