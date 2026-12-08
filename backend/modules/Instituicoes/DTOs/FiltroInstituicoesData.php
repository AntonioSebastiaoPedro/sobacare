<?php

namespace Modules\Instituicoes\DTOs;

use Modules\Shared\DTOs\Dto;

readonly class FiltroInstituicoesData extends Dto
{
    public function __construct(
        public ?string $pesquisa = null,
        public ?string $estado = null,
        public ?string $plano = null,
        public ?string $modo = null,
        public ?string $tipo = null,
        public ?string $provincia = null,
        public ?int $perPage = null,
    ) {}
}
