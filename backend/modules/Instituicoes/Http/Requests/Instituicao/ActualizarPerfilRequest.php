<?php

namespace Modules\Instituicoes\Http\Requests\Instituicao;

use Illuminate\Validation\Rule;
use Modules\Instituicoes\DTOs\PerfilInstituicaoData;
use Modules\Shared\Http\Requests\ApiRequest;

class ActualizarPerfilRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return $this->papelNaInstituicao('admin_instituicao');
    }

    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'min:3', 'max:150'],
            'nif' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:160'],
            'telefone' => ['nullable', 'string', 'regex:/^\+?244\d{9}$/'],
            'provincia' => ['required', Rule::in(config('sobacare.provincias'))],
            'municipio' => ['nullable', 'string', 'max:80'],
            'endereco' => ['nullable', 'string', 'max:255'],
            'descricao' => ['nullable', 'string', 'max:2000'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('telefone')) {
            $this->merge(['telefone' => preg_replace('/\s+/', '', (string) $this->input('telefone'))]);
        }
    }

    public function toDto(): PerfilInstituicaoData
    {
        return new PerfilInstituicaoData(
            nome: $this->string('nome')->trim()->toString(),
            nif: $this->nullableString('nif'),
            email: $this->nullableString('email'),
            telefone: $this->nullableString('telefone'),
            provincia: $this->string('provincia')->toString(),
            municipio: $this->nullableString('municipio'),
            endereco: $this->nullableString('endereco'),
            descricao: $this->nullableString('descricao'),
        );
    }
}
