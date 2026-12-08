<?php

namespace Modules\Marcacoes\Http\Requests\Utente;

use Modules\Shared\Http\Requests\ApiRequest;

/** Ver uma marcação ou o resumo (a posse é verificada no Service). */
class VerMinhaMarcacaoRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [];
    }

    public function userId(): string
    {
        return (string) $this->user()?->getAuthIdentifier();
    }
}
