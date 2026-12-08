<?php

namespace Modules\Pacientes\DTOs;

use Modules\Shared\DTOs\Dto;

/** O que a recepção pode corrigir numa ficha que ela própria registou (sem conta de utente). */
readonly class ContactosPacienteData extends Dto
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
