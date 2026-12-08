<?php

namespace Modules\Auditoria\DTOs;

use Modules\Shared\DTOs\Dto;

readonly class FiltroAuditoriaData extends Dto
{
    public function __construct(
        public ?string $modulo = null,
        public ?string $accao = null,
        public ?string $pesquisa = null,
        public ?string $de = null,
        public ?string $ate = null,
        public ?string $instituicaoId = null,
        public ?int $perPage = null,
    ) {}
}
