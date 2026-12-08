<?php

namespace Modules\Marcacoes\Http\Requests\Utente;

use Modules\Shared\Http\Requests\ApiRequest;

/** Ver ou sair da lista de espera (só as inscrições da própria conta). */
class MinhaListaEsperaRequest extends ApiRequest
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
