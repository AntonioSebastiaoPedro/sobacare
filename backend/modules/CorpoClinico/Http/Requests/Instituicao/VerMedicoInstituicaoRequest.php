<?php

namespace Modules\CorpoClinico\Http\Requests\Instituicao;

use Modules\Shared\Http\Requests\ApiRequest;

class VerMedicoInstituicaoRequest extends ApiRequest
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
