<?php

namespace Modules\CorpoClinico\Contracts\DTOs;

use Modules\Shared\DTOs\Dto;

/** O que os outros módulos (Agenda, Marcacoes) podem saber de um médico. */
readonly class MedicoSummary extends Dto
{
    public function __construct(
        public string $id,
        public string $instituicaoId,
        public ?string $unidadeId,
        public string $nome,
        public ?string $numeroOrdem,
        public bool $aceitaTeleconsulta,
        public bool $activo,
        /** @var list<array{id: string, nome: string}> */
        public array $especialidades,
    ) {}

    public function atende(string $especialidadeId): bool
    {
        return in_array($especialidadeId, array_column($this->especialidades, 'id'), true);
    }
}
