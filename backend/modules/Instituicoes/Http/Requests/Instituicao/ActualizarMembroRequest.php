<?php

namespace Modules\Instituicoes\Http\Requests\Instituicao;

use Illuminate\Validation\Rule;
use Modules\Instituicoes\DTOs\MembroData;
use Modules\Instituicoes\Enums\PapelMembro;
use Modules\Shared\Http\Requests\ApiRequest;

class ActualizarMembroRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return $this->papelNaInstituicao('admin_instituicao');
    }

    public function rules(): array
    {
        return [
            'papel' => ['required', Rule::enum(PapelMembro::class)],
            'unidade_id' => ['nullable', 'uuid', Rule::exists('unidades', 'id')->where('instituicao_id', $this->tenant()->instituicaoId())],
            'activo' => ['required', 'boolean'],
        ];
    }

    public function toDto(): MembroData
    {
        return new MembroData(
            papel: PapelMembro::from($this->string('papel')->toString()),
            unidadeId: $this->nullableString('unidade_id'),
            activo: $this->boolean('activo'),
        );
    }

    public function actorId(): string
    {
        return (string) $this->user()?->getAuthIdentifier();
    }
}
