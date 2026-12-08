<?php

namespace Modules\CorpoClinico\DTOs;

use Modules\Shared\DTOs\Dto;

readonly class OfertaData extends Dto
{
    public function __construct(
        public string $especialidadeId,
        public ?string $gabinete,
        public int $duracaoConsultaMin,
        public ?string $preco,
        public bool $activa,
    ) {}
}
