<?php

namespace Modules\Instituicoes\Http\Requests\Admin;

use Illuminate\Validation\Rule;
use Modules\Instituicoes\DTOs\AlterarEstadoData;
use Modules\Instituicoes\Enums\EstadoInstituicao;
use Modules\Shared\Http\Requests\ApiRequest;

/** Aprovar, rejeitar, suspender ou reactivar. Rejeição e suspensão exigem motivo. */
class AlterarEstadoInstituicaoRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isSuperAdmin();
    }

    public function rules(): array
    {
        return [
            'estado' => ['required', Rule::enum(EstadoInstituicao::class)],
            'motivo' => ['nullable', 'string', 'max:500', 'required_if:estado,rejeitada,suspensa'],
        ];
    }

    public function messages(): array
    {
        return ['motivo.required_if' => 'Indique o motivo (é comunicado à instituição).'];
    }

    public function toDto(): AlterarEstadoData
    {
        return new AlterarEstadoData(
            estado: EstadoInstituicao::from($this->string('estado')->toString()),
            motivo: $this->nullableString('motivo'),
        );
    }

    public function adminId(): string
    {
        return (string) $this->user()?->getAuthIdentifier();
    }
}
