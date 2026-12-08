<?php

namespace Modules\Marcacoes\Http\Requests\Instituicao;

use Modules\Shared\Http\Requests\ApiRequest;

class VerMarcacaoRequest extends ApiRequest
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
