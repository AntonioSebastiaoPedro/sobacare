<?php

namespace Modules\Marcacoes\Http\Requests\Utente;

use Modules\Shared\Http\Requests\ApiRequest;

class CancelarMinhaMarcacaoRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return ['motivo' => ['nullable', 'string', 'max:255']];
    }

    public function motivo(): ?string
    {
        return $this->nullableString('motivo');
    }

    public function userId(): string
    {
        return (string) $this->user()?->getAuthIdentifier();
    }
}
