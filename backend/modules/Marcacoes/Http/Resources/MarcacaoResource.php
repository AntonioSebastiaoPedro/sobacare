<?php

namespace Modules\Marcacoes\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Marcacoes\Contracts\DTOs\MarcacaoSummary;

/**
 * @property MarcacaoSummary $resource
 */
class MarcacaoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $m = $this->resource;

        return [
            'id' => $m->id,
            'codigo' => $m->codigo,
            'estado' => $m->estado,
            'canal' => $m->canal,
            'modalidade' => $m->modalidade,
            'inicio' => $m->inicio,
            'fim' => $m->fim,
            'observacoes' => $m->observacoes,
            'motivo_cancelamento' => $m->motivoCancelamento,
            'cancelada_por' => $m->canceladaPor,
            'reagendada_de_id' => $m->reagendadaDeId,
            'instituicao' => ['id' => $m->instituicaoId, 'nome' => $m->instituicaoNome],
            'unidade' => $m->unidadeId ? ['id' => $m->unidadeId, 'nome' => $m->unidadeNome, 'endereco' => $m->unidadeEndereco] : null,
            'medico' => ['id' => $m->medicoId, 'nome' => $m->medicoNome],
            'especialidade' => ['id' => $m->especialidadeId, 'nome' => $m->especialidadeNome, 'gabinete' => $m->gabinete],
            'paciente' => ['id' => $m->pacienteId, 'nome' => $m->pacienteNome, 'processo' => $m->pacienteProcesso, 'telefone' => $m->pacienteTelefone],
            'criada_em' => $m->criadaEm,
            'confirmar_ate' => $m->confirmarAte,
        ];
    }
}
