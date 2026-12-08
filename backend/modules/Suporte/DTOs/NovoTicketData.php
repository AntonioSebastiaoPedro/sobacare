<?php

namespace Modules\Suporte\DTOs;

use Modules\Shared\DTOs\Dto;
use Modules\Suporte\Enums\CategoriaTicket;

readonly class NovoTicketData extends Dto
{
    public function __construct(
        public string $assunto,
        public CategoriaTicket $categoria,
        public string $mensagem,
    ) {}
}
