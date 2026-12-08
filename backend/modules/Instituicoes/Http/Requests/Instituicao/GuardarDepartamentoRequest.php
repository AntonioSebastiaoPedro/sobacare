<?php

namespace Modules\Instituicoes\Http\Requests\Instituicao;

use Illuminate\Validation\Rule;
use Modules\Instituicoes\DTOs\DepartamentoData;
use Modules\Shared\Http\Requests\ApiRequest;

class GuardarDepartamentoRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return $this->papelNaInstituicao('admin_instituicao');
    }

    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:150'],
            'unidade_id' => ['nullable', 'uuid', Rule::exists('unidades', 'id')->where('instituicao_id', $this->tenant()->instituicaoId())],
            'categoria' => ['nullable', 'string', 'max:60'],
            'responsavel' => ['nullable', 'string', 'max:150'],
            'descricao' => ['nullable', 'string', 'max:2000'],
            'activo' => ['sometimes', 'boolean'],
        ];
    }

    public function toDto(): DepartamentoData
    {
        return new DepartamentoData(
            nome: $this->string('nome')->trim()->toString(),
            unidadeId: $this->nullableString('unidade_id'),
            categoria: $this->nullableString('categoria'),
            responsavel: $this->nullableString('responsavel'),
            descricao: $this->nullableString('descricao'),
            activo: $this->has('activo') ? $this->boolean('activo') : true,
        );
    }
}
