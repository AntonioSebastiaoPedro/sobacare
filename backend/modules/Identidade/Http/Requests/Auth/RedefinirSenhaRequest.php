<?php

namespace Modules\Identidade\Http\Requests\Auth;

use Illuminate\Validation\Rules\Password;
use Modules\Identidade\DTOs\RedefinirSenhaData;
use Modules\Shared\Http\Requests\ApiRequest;

class RedefinirSenhaRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'email'],
            'token' => ['required', 'string'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ];
    }

    public function toDto(): RedefinirSenhaData
    {
        return new RedefinirSenhaData(
            email: $this->string('email')->toString(),
            token: $this->string('token')->toString(),
            password: $this->string('password')->toString(),
        );
    }
}
