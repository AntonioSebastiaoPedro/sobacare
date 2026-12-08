<?php

namespace Modules\Pacientes\DTOs;

use Modules\Shared\DTOs\Dto;

readonly class DependenteData extends Dto
{
    public function __construct(
        public string $nome,
        public string $parentesco,
        public ?string $bi,
        public ?string $dataNascimento,
        public ?string $sexo,
        public ?string $convenio,
    ) {}
}
