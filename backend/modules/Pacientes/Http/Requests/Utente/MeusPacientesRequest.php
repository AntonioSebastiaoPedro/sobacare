<?php

namespace Modules\Pacientes\Http\Requests\Utente;

use Modules\Shared\Http\Requests\ApiRequest;

/** O utente e os seus dependentes (para escolher para quem é a consulta). */
class MeusPacientesRequest extends ApiRequest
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
