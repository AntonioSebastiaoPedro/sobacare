<?php

namespace Modules\Pacientes\DTOs;

use Modules\Shared\DTOs\Dto;

/** Resultado (ou pré-visualização) de uma importação CSV de pacientes. */
readonly class RelatorioImportacao extends Dto
{
    public function __construct(
        /** true = só pré-visualização, nada foi gravado */
        public bool $simulacao,
        public int $total,
        /** Fichas criadas (ou a criar). */
        public int $novas,
        /** Já existiam na rede (mesmo B.I.): ligadas à instituição sem alterar os dados. */
        public int $ligadas,
        /** Já eram pacientes da instituição. */
        public int $existentes,
        public int $erros,
        /** @var list<array{linha: int, nome: string, estado: string, mensagem: string}> as linhas que não são "nova", no máximo MAX_LINHAS */
        public array $linhas,
    ) {}
}
