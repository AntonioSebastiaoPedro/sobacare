<?php

namespace Modules\Instituicoes\DTOs;

use Modules\Shared\DTOs\Dto;

readonly class PerfilInstituicaoData extends Dto
{
    public function __construct(
        public string $nome,
        public ?string $nif,
        public ?string $email,
        public ?string $telefone,
        public string $provincia,
        public ?string $municipio,
        public ?string $endereco,
        public ?string $descricao,
    ) {}
}
