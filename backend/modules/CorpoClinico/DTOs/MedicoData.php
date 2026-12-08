<?php

namespace Modules\CorpoClinico\DTOs;

use Modules\CorpoClinico\Enums\Vinculo;
use Modules\Shared\DTOs\Dto;

readonly class MedicoData extends Dto
{
    public function __construct(
        public string $nome,
        public ?string $numeroOrdem,
        public Vinculo $vinculo,
        public ?string $email,
        public ?string $telefone,
        public ?string $unidadeId,
        public ?string $apresentacao,
        public bool $aceitaTeleconsulta,
        public bool $activo,
        /** @var list<string> */
        public array $especialidadeIds,
    ) {}
}
