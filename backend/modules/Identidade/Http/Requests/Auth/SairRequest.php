<?php

namespace Modules\Identidade\Http\Requests\Auth;

use Modules\Shared\Http\Requests\ApiRequest;

class SairRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [];
    }
}
