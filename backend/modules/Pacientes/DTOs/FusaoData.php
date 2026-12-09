<?php

namespace Modules\Pacientes\DTOs;

use Modules\Shared\DTOs\Dto;

readonly class FusaoData extends Dto
{
    /** Campos que se podem escolher campo a campo. */
    public const CAMPOS = ['nome', 'bi', 'data_nascimento', 'sexo', 'telefone', 'email', 'convenio'];

    public function __construct(
        public string $principalId,
        public string $duplicadoId,
        /** @var array<string, 'principal'|'duplicado'> campo => de que ficha vem o valor (por omissão: principal, ou o duplicado se a principal estiver vazia) */
        public array $manter,
    ) {}
}
