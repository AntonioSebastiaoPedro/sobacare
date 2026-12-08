<?php

namespace Modules\Pacientes\DTOs;

use Modules\Shared\DTOs\Dto;

readonly class NovoPacienteData extends Dto
{
    public function __construct(
        public string $nome,
        public ?string $telefone,
        public ?string $email,
        public ?string $bi,
        public ?string $dataNascimento,
        public ?string $sexo,
        public ?string $convenio,
    ) {}
}
