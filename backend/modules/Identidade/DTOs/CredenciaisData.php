<?php

namespace Modules\Identidade\DTOs;

use Modules\Shared\DTOs\Dto;

readonly class CredenciaisData extends Dto
{
    public function __construct(
        public string $email,
        public string $password,
        public bool $lembrar = false,
    ) {}
}
