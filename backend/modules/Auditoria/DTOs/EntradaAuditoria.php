<?php

namespace Modules\Auditoria\DTOs;

use Modules\Shared\DTOs\Dto;

readonly class EntradaAuditoria extends Dto
{
    public function __construct(
        public string $accao,
        public string $modulo,
        public string $descricao,
        public ?string $actorId = null,
        public ?string $instituicaoId = null,
        public ?string $alvoTipo = null,
        public ?string $alvoId = null,
        /** @var array<string, mixed> */
        public array $dados = [],
    ) {}
}
