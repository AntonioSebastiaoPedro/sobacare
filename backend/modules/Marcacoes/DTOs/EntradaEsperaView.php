<?php

namespace Modules\Marcacoes\DTOs;

use Modules\Shared\DTOs\Dto;

/** Inscrição na lista de espera com os nomes (para o portal do utente). */
readonly class EntradaEsperaView extends Dto
{
    public function __construct(
        public string $id,
        public string $pacienteId,
        public string $pacienteNome,
        public string $medicoId,
        public string $medicoNome,
        public string $especialidadeId,
        public string $especialidadeNome,
        public string $instituicaoNome,
        public string $modalidade,
        public string $de,
        public string $ate,
        public ?string $ultimoAvisoEm,
    ) {}
}
