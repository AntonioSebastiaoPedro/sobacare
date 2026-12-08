<?php

namespace Modules\Suporte\Http\Requests\Publico;

use Modules\Shared\Http\Requests\ApiRequest;

class FaqsRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['publico' => ['nullable', 'in:utente,instituicao']];
    }

    public function publico(): ?string
    {
        return $this->nullableString('publico');
    }
}
