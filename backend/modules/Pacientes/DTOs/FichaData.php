<?php

namespace Modules\Pacientes\DTOs;

use Modules\Shared\DTOs\Dto;

/** Dados clínico-administrativos do próprio utente (o nome e os contactos vêm da conta). */
readonly class FichaData extends Dto
{
    public function __construct(
        public ?string $bi,
        public ?string $dataNascimento,
        public ?string $sexo,
        public ?string $convenio,
    ) {}
}
