<?php

namespace Modules\Pacientes\Http\Requests\Instituicao;

use Modules\Pacientes\DTOs\ContactosPacienteData;
use Modules\Shared\Http\Requests\ApiRequest;

class CorrigirPacienteRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return $this->papelNaInstituicao('admin_instituicao', 'recepcionista');
    }

    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'min:3', 'max:150'],
            'telefone' => ['required', 'string', 'regex:/^\+?244\d{9}$/'],
            'email' => ['nullable', 'email', 'max:160'],
            'bi' => ['nullable', 'string', 'regex:/^\d{6,9}[A-Z]{2}\d{3}$/'],
            'data_nascimento' => ['nullable', 'date', 'before:tomorrow'],
            'sexo' => ['nullable', 'in:M,F'],
            'convenio' => ['nullable', 'string', 'max:80'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'telefone' => preg_replace('/\s+/', '', (string) $this->input('telefone')),
            'bi' => $this->filled('bi') ? mb_strtoupper(preg_replace('/\s+/', '', (string) $this->input('bi'))) : null,
        ]);
    }

    public function toDto(): ContactosPacienteData
    {
        return new ContactosPacienteData(
            nome: $this->string('nome')->trim()->toString(),
            telefone: $this->nullableString('telefone'),
            email: $this->nullableString('email'),
            bi: $this->nullableString('bi'),
            dataNascimento: $this->nullableString('data_nascimento'),
            sexo: $this->nullableString('sexo'),
            convenio: $this->nullableString('convenio'),
        );
    }
}
