<?php

namespace Modules\CorpoClinico\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\CorpoClinico\DTOs\MedicoComContexto;

/**
 * Médico na pesquisa dos utentes e na lista global do admin (com instituição e unidade).
 *
 * @property MedicoComContexto $resource
 */
class MedicoPublicoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $m = $this->resource->medico;
        $i = $this->resource->instituicao;
        $u = $this->resource->unidade;

        return [
            'id' => $m->id,
            'nome' => $m->nome,
            'numero_ordem' => $m->numero_ordem,
            'apresentacao' => $m->apresentacao,
            'aceita_teleconsulta' => $m->aceita_teleconsulta,
            'activo' => $m->activo,
            'especialidades' => EspecialidadeResource::collection($m->especialidades),
            'instituicao' => $i ? ['id' => $i->id, 'nome' => $i->nome, 'slug' => $i->slug, 'provincia' => $i->provincia, 'municipio' => $i->municipio] : null,
            'unidade' => $u ? ['id' => $u->id, 'nome' => $u->nome, 'endereco' => $u->endereco, 'municipio' => $u->municipio] : null,
        ];
    }
}
