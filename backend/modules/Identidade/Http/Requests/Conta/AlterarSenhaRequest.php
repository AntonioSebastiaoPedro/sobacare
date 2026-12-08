<?php

namespace Modules\Identidade\Http\Requests\Conta;

use Illuminate\Validation\Rules\Password;
use Modules\Identidade\Models\User;
use Modules\Shared\Http\Requests\ApiRequest;

class AlterarSenhaRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'senha_actual' => ['required', 'string'],
            'password' => ['required', 'confirmed', 'different:senha_actual', Password::min(8)->letters()->numbers()],
        ];
    }

    public function conta(): User
    {
        /** @var User */
        return $this->user();
    }
}
