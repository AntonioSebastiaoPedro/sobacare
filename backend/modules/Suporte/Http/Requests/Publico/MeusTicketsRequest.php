<?php

namespace Modules\Suporte\Http\Requests\Publico;

use Modules\Shared\Http\Requests\ApiRequest;

/** Listar ou ver os próprios tickets (a posse é verificada no Service). */
class MeusTicketsRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return $this->paginationRules();
    }

    public function userId(): string
    {
        return (string) $this->user()?->getAuthIdentifier();
    }
}
