<?php

namespace Modules\CorpoClinico\Http\Requests\Instituicao;

use Illuminate\Validation\Rule;
use Modules\CorpoClinico\DTOs\MedicoData;
use Modules\CorpoClinico\Enums\Vinculo;
use Modules\Shared\Http\Requests\ApiRequest;

class GuardarMedicoRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return $this->papelNaInstituicao('admin_instituicao');
    }

    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'min:3', 'max:150'],
            'numero_ordem' => ['nullable', 'string', 'max:30'],
            'vinculo' => ['required', Rule::enum(Vinculo::class)],
            'email' => ['nullable', 'email', 'max:160'],
            'telefone' => ['nullable', 'string', 'regex:/^\+?244\d{9}$/'],
            'unidade_id' => ['nullable', 'uuid'],
            'apresentacao' => ['nullable', 'string', 'max:2000'],
            'aceita_teleconsulta' => ['sometimes', 'boolean'],
            'activo' => ['sometimes', 'boolean'],
            'especialidade_ids' => ['required', 'array', 'min:1', 'max:5'],
            'especialidade_ids.*' => ['uuid', 'distinct'],
        ];
    }

    public function messages(): array
    {
        return ['especialidade_ids.required' => 'Escolha pelo menos uma especialidade.'];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'telefone' => $this->filled('telefone') ? preg_replace('/\s+/', '', (string) $this->input('telefone')) : null,
            'numero_ordem' => $this->filled('numero_ordem') ? mb_strtoupper(trim((string) $this->input('numero_ordem'))) : null,
        ]);
    }

    public function toDto(): MedicoData
    {
        return new MedicoData(
            nome: $this->string('nome')->trim()->toString(),
            numeroOrdem: $this->nullableString('numero_ordem'),
            vinculo: Vinculo::from($this->string('vinculo')->toString()),
            email: $this->nullableString('email'),
            telefone: $this->nullableString('telefone'),
            unidadeId: $this->nullableString('unidade_id'),
            apresentacao: $this->nullableString('apresentacao'),
            aceitaTeleconsulta: $this->boolean('aceita_teleconsulta'),
            activo: $this->has('activo') ? $this->boolean('activo') : true,
            especialidadeIds: array_values(array_map('strval', (array) $this->input('especialidade_ids', []))),
        );
    }
}
