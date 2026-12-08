<?php

namespace Modules\Instituicoes\Contracts\DTOs;

use Modules\Shared\DTOs\Dto;

/** O que os outros módulos podem saber de uma instituição. */
readonly class InstituicaoSummary extends Dto
{
    public function __construct(
        public string $id,
        public string $nome,
        public string $slug,
        public string $tipo,
        public string $provincia,
        public ?string $municipio,
        public string $plano,
        public string $modoConectividade,
        public string $estado,
        /** Marcações do portal ficam logo confirmadas. */
        public bool $confirmacaoAutomatica = false,
        /** Horas que a instituição tem para confirmar uma marcação do portal antes de ficar confirmada sozinha. */
        public int $prazoConfirmacaoHoras = 24,
    ) {}
}
