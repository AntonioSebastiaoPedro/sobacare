<?php

namespace Modules\Identidade\Http\Requests\Conta;

use Modules\Identidade\Models\User;
use Modules\Shared\Http\Requests\ApiRequest;

class PreferenciasNotificacaoRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'whatsapp' => ['sometimes', 'boolean'],
            'sms' => ['sometimes', 'boolean'],
            'email' => ['sometimes', 'boolean'],
        ];
    }

    public function conta(): User
    {
        /** @var User */
        return $this->user();
    }

    /** @return array<string, bool> */
    public function preferencias(): array
    {
        return array_map('boolval', $this->safe()->only(['whatsapp', 'sms', 'email']));
    }
}
