<?php

namespace Modules\Instituicoes\Contracts\DTOs;

use Modules\Shared\DTOs\Dto;

readonly class UnidadeSummary extends Dto
{
    public function __construct(
        public string $id,
        public string $instituicaoId,
        public string $nome,
        public string $provincia,
        public ?string $municipio,
        public ?string $endereco,
        public bool $activa,
    ) {}
}
