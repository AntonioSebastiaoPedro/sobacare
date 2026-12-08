<?php

namespace Modules\Identidade\Http\Requests\Auth;

use Illuminate\Validation\Rules\Password;
use Modules\Identidade\DTOs\RegistoUtenteData;
use Modules\Shared\Http\Requests\ApiRequest;

class RegistoRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return $this->user() === null;
    }

    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'min:3', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:160', 'unique:users,email'],
            'telefone' => ['required', 'string', 'regex:/^\+?244\s?9\d{2}\s?\d{3}\s?\d{3}$/', 'unique:users,telefone'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'bi' => ['nullable', 'string', 'regex:/^\d{6,9}[A-Z]{2}\d{3}$/'],
            'data_nascimento' => ['nullable', 'date', 'before:today'],
            'sexo' => ['nullable', 'in:M,F'],
            // Lei n.º 22/11: consentimento explícito para o tratamento de dados de saúde.
            'aceita_termos' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'telefone.regex' => 'Indique um número de telemóvel angolano (ex.: +244 923 000 000).',
            'bi.regex' => 'O número do B.I. tem algarismos, 2 letras da província e 3 algarismos (ex.: 0029314LA032).',
            'aceita_termos.accepted' => 'Tem de aceitar os termos de uso e a política de privacidade.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => mb_strtolower(trim((string) $this->input('email'))),
            'telefone' => preg_replace('/\s+/', '', (string) $this->input('telefone')),
            'bi' => $this->filled('bi') ? mb_strtoupper(preg_replace('/\s+/', '', (string) $this->input('bi'))) : null,
        ]);
    }

    public function toDto(): RegistoUtenteData
    {
        return new RegistoUtenteData(
            nome: $this->string('nome')->trim()->toString(),
            email: $this->string('email')->toString(),
            telefone: $this->input('telefone'),
            password: $this->string('password')->toString(),
            bi: $this->input('bi'),
            dataNascimento: $this->input('data_nascimento'),
            sexo: $this->input('sexo'),
            versaoTermos: config('sobacare.versao_termos'),
        );
    }
}
