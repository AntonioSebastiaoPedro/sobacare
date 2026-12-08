<?php

namespace Modules\Instituicoes\DTOs;

use Modules\Identidade\Contracts\DTOs\UserSummary;
use Modules\Instituicoes\Models\Membro;
use Modules\Shared\DTOs\Dto;

/** Membro da equipa com os dados da conta (que vivem no módulo Identidade). */
readonly class MembroComUtilizador extends Dto
{
    public function __construct(
        public Membro $membro,
        public ?UserSummary $utilizador,
    ) {}
}
