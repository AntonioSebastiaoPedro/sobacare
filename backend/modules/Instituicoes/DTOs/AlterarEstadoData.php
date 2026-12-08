<?php

namespace Modules\Instituicoes\DTOs;

use Modules\Instituicoes\Enums\EstadoInstituicao;
use Modules\Shared\DTOs\Dto;

readonly class AlterarEstadoData extends Dto
{
    public function __construct(
        public EstadoInstituicao $estado,
        public ?string $motivo,
    ) {}
}
