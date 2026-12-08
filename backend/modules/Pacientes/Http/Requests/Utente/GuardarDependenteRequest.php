<?php

namespace Modules\Pacientes\Http\Requests\Utente;

use Modules\Pacientes\DTOs\DependenteData;
use Modules\Shared\Http\Requests\ApiRequest;

class GuardarDependenteRequest extends ApiRequest
{
    public const PARENTESCOS = ['Cônjuge', 'Filho', 'Filha', 'Pai', 'Mãe', 'Irmão', 'Irmã', 'Avô', 'Avó', 'Neto', 'Neta', 'Outro'];

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'min:3', 'max:150'],
            'parentesco' => ['required', 'in:'.implode(',', self::PARENTESCOS)],
            'bi' => ['nullable', 'string', 'regex:/^\d{6,9}[A-Z]{2}\d{3}$/'],
            'data_nascimento' => ['required', 'date', 'before:tomorrow', 'after:1900-01-01'],
            'sexo' => ['nullable', 'in:M,F'],
            'convenio' => ['nullable', 'string', 'max:80'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['bi' => $this->filled('bi') ? mb_strtoupper(preg_replace('/\s+/', '', (string) $this->input('bi'))) : null]);
    }

    public function toDto(): DependenteData
    {
        return new DependenteData(
            nome: $this->string('nome')->trim()->toString(),
            parentesco: $this->string('parentesco')->toString(),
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
