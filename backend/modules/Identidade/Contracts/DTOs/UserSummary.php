<?php

namespace Modules\Identidade\Contracts\DTOs;

use Modules\Shared\DTOs\Dto;

/** O que os outros módulos podem saber de um utilizador. */
readonly class UserSummary extends Dto
{
    public function __construct(
        public string $id,
        public string $nome,
        public string $email,
        public ?string $telefone,
        public string $papel,
        public bool $activo,
        /** @var array<string, bool> */
        public array $preferenciasNotificacao = [],
    ) {}
}
