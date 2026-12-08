<?php

namespace Modules\Instituicoes\DTOs;

use Modules\Shared\DTOs\Dto;

readonly class DepartamentoData extends Dto
{
    public function __construct(
        public string $nome,
        public ?string $unidadeId,
        public ?string $categoria,
        public ?string $responsavel,
        public ?string $descricao,
        public bool $activo,
    ) {}
}
