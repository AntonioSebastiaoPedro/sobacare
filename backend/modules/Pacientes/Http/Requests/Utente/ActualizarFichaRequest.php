<?php

namespace Modules\Pacientes\Http\Requests\Utente;

use Modules\Pacientes\DTOs\FichaData;
use Modules\Shared\Http\Requests\ApiRequest;

class ActualizarFichaRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'bi' => ['nullable', 'string', 'regex:/^\d{6,9}[A-Z]{2}\d{3}$/'],
            'data_nascimento' => ['nullable', 'date', 'before:tomorrow', 'after:1900-01-01'],
            'sexo' => ['nullable', 'in:M,F'],
            'convenio' => ['nullable', 'string', 'max:80'],
        ];
    }

    public function messages(): array
    {
        return ['bi.regex' => 'O número do B.I. tem algarismos, 2 letras da província e 3 algarismos (ex.: 0029314LA032).'];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['bi' => $this->filled('bi') ? mb_strtoupper(preg_replace('/\s+/', '', (string) $this->input('bi'))) : null]);
    }

    public function toDto(): FichaData
    {
        return new FichaData(
            bi: $this->nullableString('bi'),
            dataNascimento: $this->nullableString('data_nascimento'),
            sexo: $this->nullableString('sexo'),
            convenio: $this->nullableString('convenio'),
        );
    }

    public function userId(): string
    {
        return (string) $this->user()?->getAuthIdentifier();
    }
}
