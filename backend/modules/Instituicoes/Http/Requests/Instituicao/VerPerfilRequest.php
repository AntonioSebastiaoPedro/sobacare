<?php

namespace Modules\Instituicoes\Http\Requests\Instituicao;

use Modules\Shared\Http\Requests\ApiRequest;

class VerPerfilRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return $this->tenant()->has();
    }

    public function rules(): array
    {
        return [];
    }
}
