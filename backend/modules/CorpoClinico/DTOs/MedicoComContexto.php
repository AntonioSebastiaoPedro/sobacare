<?php

namespace Modules\CorpoClinico\DTOs;

use Modules\CorpoClinico\Models\Medico;
use Modules\Instituicoes\Contracts\DTOs\InstituicaoSummary;
use Modules\Instituicoes\Contracts\DTOs\UnidadeSummary;
use Modules\Shared\DTOs\Dto;

/** Médico com a instituição e a unidade (dados do módulo Instituicoes) para apresentação. */
readonly class MedicoComContexto extends Dto
{
    public function __construct(
        public Medico $medico,
        public ?InstituicaoSummary $instituicao,
        public ?UnidadeSummary $unidade,
        /** @var array<string, array{preco: string|null, duracao_consulta_min: int}> oferta da instituição por especialidade */
        public array $ofertas = [],
    ) {}
}
