<?php

namespace Modules\Instituicoes\DTOs;

use Modules\Shared\DTOs\Dto;

/** Como a instituição trata as marcações feitas pelos utentes no portal. */
readonly class RegrasMarcacaoData extends Dto
{
    public function __construct(
        public bool $confirmacaoAutomatica,
        public int $prazoConfirmacaoHoras,
    ) {}
}
