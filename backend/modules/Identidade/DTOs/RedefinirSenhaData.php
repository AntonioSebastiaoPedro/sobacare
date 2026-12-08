<?php

namespace Modules\Identidade\DTOs;

use Modules\Shared\DTOs\Dto;

readonly class RedefinirSenhaData extends Dto
{
    public function __construct(
        public string $email,
        public string $token,
        public string $password,
    ) {}
}
