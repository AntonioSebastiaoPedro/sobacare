<?php

namespace Modules\Marcacoes\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Marcacoes\DTOs\EntradaEsperaView;

/**
 * @property EntradaEsperaView $resource
 */
class EntradaEsperaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $e = $this->resource;

        return [
            'id' => $e->id,
            'paciente' => ['id' => $e->pacienteId, 'nome' => $e->pacienteNome],
            'medico' => ['id' => $e->medicoId, 'nome' => $e->medicoNome],
            'especialidade' => ['id' => $e->especialidadeId, 'nome' => $e->especialidadeNome],
            'instituicao' => ['nome' => $e->instituicaoNome],
            'modalidade' => $e->modalidade,
            'de' => $e->de,
            'ate' => $e->ate,
            'ultimo_aviso_em' => $e->ultimoAvisoEm,
        ];
    }
}
