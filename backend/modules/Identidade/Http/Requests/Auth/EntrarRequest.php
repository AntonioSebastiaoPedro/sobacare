<?php

namespace Modules\Identidade\Http\Requests\Auth;

use Modules\Identidade\DTOs\CredenciaisData;
use Modules\Shared\Http\Requests\ApiRequest;

class EntrarRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'lembrar' => ['sometimes', 'boolean'],
        ];
    }

    public function toDto(): CredenciaisData
    {
        return new CredenciaisData(
            email: $this->string('email')->toString(),
            password: $this->string('password')->toString(),
            lembrar: $this->boolean('lembrar'),
        );
    }
}
