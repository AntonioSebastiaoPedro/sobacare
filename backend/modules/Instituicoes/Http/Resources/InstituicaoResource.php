<?php

namespace Modules\Instituicoes\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Instituicoes\Models\Instituicao;

/**
 * Vista completa (portal da instituição e admin).
 *
 * @mixin Instituicao
 */
class InstituicaoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nome' => $this->nome,
            'slug' => $this->slug,
            'tipo' => $this->tipo->value,
            'tipo_label' => $this->tipo->label(),
            'nif' => $this->nif,
            'email' => $this->email,
            'telefone' => $this->telefone,
            'provincia' => $this->provincia,
            'municipio' => $this->municipio,
            'endereco' => $this->endereco,
            'descricao' => $this->descricao,
            'plano' => $this->plano->value,
            'modo_conectividade' => $this->modo_conectividade->value,
            'modo_conectividade_label' => $this->modo_conectividade->label(),
            'estado' => $this->estado->value,
            'motivo_estado' => $this->motivo_estado,
            'aprovada_em' => $this->aprovada_em?->toIso8601String(),
            'confirmacao_automatica' => (bool) $this->confirmacao_automatica,
            'prazo_confirmacao_horas' => (int) $this->prazo_confirmacao_horas,
            'unidades_count' => $this->whenCounted('unidades'),
            'criada_em' => $this->created_at?->toIso8601String(),
        ];
    }
}
