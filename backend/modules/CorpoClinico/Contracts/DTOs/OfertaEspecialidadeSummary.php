<?php

namespace Modules\CorpoClinico\Contracts\DTOs;

use Modules\Shared\DTOs\Dto;

/** Especialidade tal como uma instituição a oferece (duração da consulta, gabinete, preço). */
readonly class OfertaEspecialidadeSummary extends Dto
{
    public function __construct(
        public string $especialidadeId,
        public string $instituicaoId,
        public string $nome,
        public string $codigo,
        public ?string $gabinete,
        public int $duracaoConsultaMin,
        public ?string $preco,
        public bool $activa,
    ) {}
}
