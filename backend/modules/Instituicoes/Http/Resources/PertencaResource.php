<?php

namespace Modules\Instituicoes\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Instituicoes\Models\Membro;

/**
 * Uma instituição a que o utilizador pertence, com o seu papel (selector de instituição).
 *
 * @mixin Membro
 */
class PertencaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'papel' => $this->papel->value,
            'papel_label' => $this->papel->label(),
            'unidade' => $this->unidade ? ['id' => $this->unidade->id, 'nome' => $this->unidade->nome] : null,
            'instituicao' => [
                'id' => $this->instituicao->id,
                'nome' => $this->instituicao->nome,
                'slug' => $this->instituicao->slug,
                'estado' => $this->instituicao->estado->value,
                'motivo_estado' => $this->instituicao->motivo_estado,
                'plano' => $this->instituicao->plano->value,
                'modo_conectividade' => $this->instituicao->modo_conectividade->value,
            ],
        ];
    }
}
