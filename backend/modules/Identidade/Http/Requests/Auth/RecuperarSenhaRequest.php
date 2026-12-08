<?php

namespace Modules\Identidade\Http\Requests\Auth;

use Modules\Shared\Http\Requests\ApiRequest;

class RecuperarSenhaRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['email' => ['required', 'email']];
    }

    public function email(): string
    {
        return $this->string('email')->toString();
    }
}
