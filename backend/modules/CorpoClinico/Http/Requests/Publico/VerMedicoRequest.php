<?php

namespace Modules\CorpoClinico\Http\Requests\Publico;

use Modules\Shared\Http\Requests\ApiRequest;

class VerMedicoRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [];
    }
}
