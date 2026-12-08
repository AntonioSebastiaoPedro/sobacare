<?php

namespace Modules\Marcacoes\DTOs;

use Carbon\CarbonImmutable;
use Modules\Shared\DTOs\Dto;

readonly class FiltroMarcacoesData extends Dto
{
    public function __construct(
        public ?CarbonImmutable $de = null,
        public ?CarbonImmutable $ate = null,
        public ?string $medicoId = null,
        public ?string $unidadeId = null,
        /** @var list<string>|null */
        public ?array $estados = null,
        /** @var list<string>|null */
        public ?array $pacienteIds = null,
        public bool $maisRecentesPrimeiro = false,
        public ?int $perPage = null,
        public ?string $pacienteId = null,
    ) {}

    /** O mesmo filtro, restrito a um médico (ex.: o médico que entrou no portal só vê as suas consultas). */
    public function soDoMedico(string $medicoId): self
    {
        return new self($this->de, $this->ate, $medicoId, $this->unidadeId, $this->estados, $this->pacienteIds, $this->maisRecentesPrimeiro, $this->perPage, $this->pacienteId);
    }
}
