<?php

namespace Modules\Instituicoes\Http\Requests\Instituicao;

use Illuminate\Validation\Rule;
use Modules\Instituicoes\DTOs\UnidadeData;
use Modules\Shared\Http\Requests\ApiRequest;

/** Criar ou editar uma unidade/sede. */
class GuardarUnidadeRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return $this->papelNaInstituicao('admin_instituicao');
    }

    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:150'],
            'provincia' => ['required', Rule::in(config('sobacare.provincias'))],
            'municipio' => ['nullable', 'string', 'max:80'],
            'endereco' => ['nullable', 'string', 'max:255'],
            'telefone' => ['nullable', 'string', 'regex:/^\+?244\d{9}$/'],
            'principal' => ['sometimes', 'boolean'],
            'activa' => ['sometimes', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('telefone')) {
            $this->merge(['telefone' => preg_replace('/\s+/', '', (string) $this->input('telefone'))]);
        }
    }

    public function toDto(): UnidadeData
    {
        return new UnidadeData(
            nome: $this->string('nome')->trim()->toString(),
            provincia: $this->string('provincia')->toString(),
            municipio: $this->nullableString('municipio'),
            endereco: $this->nullableString('endereco'),
            telefone: $this->nullableString('telefone'),
            principal: $this->boolean('principal'),
            activa: $this->has('activa') ? $this->boolean('activa') : true,
        );
    }
}
