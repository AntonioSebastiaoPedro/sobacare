<?php

namespace Modules\Pacientes\DTOs;

use Modules\Pacientes\Models\Paciente;
use Modules\Shared\DTOs\Dto;

/** Duas fichas que parecem ser a mesma pessoa. */
readonly class ParDuplicado extends Dto
{
    public function __construct(
        public Paciente $a,
        public Paciente $b,
        /** nome_nascimento | telefone */
        public string $motivo,
    ) {}
}
