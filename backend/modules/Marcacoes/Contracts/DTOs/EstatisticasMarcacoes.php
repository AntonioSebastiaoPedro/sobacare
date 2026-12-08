<?php

namespace Modules\Marcacoes\Contracts\DTOs;

use Modules\Shared\DTOs\Dto;

/** Agregados de marcações num período (relatórios; KPIs da secção 12 do modelo de negócio). */
readonly class EstatisticasMarcacoes extends Dto
{
    public function __construct(
        public int $total,
        /** @var array<string, int> */
        public array $porEstado,
        /** @var array<string, int> */
        public array $porCanal,
        /** @var array<string, int> */
        public array $porModalidade,
        /** @var array<string, int> AAAA-MM-DD => total */
        public array $porDia,
        /** @var array<string, int> especialidade_id => total */
        public array $porEspecialidade,
        /** @var array<string, int> medico_id => total */
        public array $porMedico,
        /** @var array<string, int> instituicao_id => total */
        public array $porInstituicao,
        /** % de marcações canceladas (meta < 15%). */
        public float $taxaCancelamento,
        /** Horas, em média, entre o pedido no portal e a confirmação (meta < 24 h). */
        public ?float $horasMediasAteConfirmacao,
    ) {}
}
