<?php

namespace Modules\Notificacoes\DTOs;

use Modules\Shared\DTOs\Dto;

/** Mensagem pronta a enviar: versão longa (e-mail) e curta (WhatsApp/SMS). */
readonly class Mensagem extends Dto
{
    public function __construct(
        public string $assunto,
        public string $saudacao,
        /** @var list<string> */
        public array $linhas,
        public string $textoCurto,
        public ?string $accaoTexto = null,
        public ?string $accaoUrl = null,
    ) {}
}
