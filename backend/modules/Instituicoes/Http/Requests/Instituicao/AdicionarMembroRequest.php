<?php

namespace Modules\Instituicoes\Http\Requests\Instituicao;

use Illuminate\Validation\Rule;
use Modules\Instituicoes\DTOs\NovoMembroData;
use Modules\Instituicoes\Enums\PapelMembro;
use Modules\Shared\Http\Requests\ApiRequest;

class AdicionarMembroRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return $this->papelNaInstituicao('admin_instituicao');
    }

    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'min:3', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:160'],
            'telefone' => ['nullable', 'string', 'regex:/^\+?244\d{9}$/'],
            'papel' => ['required', Rule::enum(PapelMembro::class)],
            'unidade_id' => ['nullable', 'uuid', Rule::exists('unidades', 'id')->where('instituicao_id', $this->tenant()->instituicaoId())],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => mb_strtolower(trim((string) $this->input('email'))),
            'telefone' => $this->filled('telefone') ? preg_replace('/\s+/', '', (string) $this->input('telefone')) : null,
        ]);
    }

    public function toDto(): NovoMembroData
    {
        return new NovoMembroData(
            nome: $this->string('nome')->trim()->toString(),
            email: $this->string('email')->toString(),
            telefone: $this->nullableString('telefone'),
            papel: PapelMembro::from($this->string('papel')->toString()),
            unidadeId: $this->nullableString('unidade_id'),
        );
    }
}
