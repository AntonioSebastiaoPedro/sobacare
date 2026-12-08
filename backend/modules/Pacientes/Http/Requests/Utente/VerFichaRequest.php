<?php

namespace Modules\Pacientes\Http\Requests\Utente;

use Modules\Shared\Http\Requests\ApiRequest;

/** Ler a ficha ou remover um dependente (a posse é verificada no Service). */
class VerFichaRequest extends ApiRequest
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
