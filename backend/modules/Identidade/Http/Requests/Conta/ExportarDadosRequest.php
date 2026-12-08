<?php

namespace Modules\Identidade\Http\Requests\Conta;

use Modules\Identidade\Models\User;
use Modules\Shared\Http\Requests\ApiRequest;

class ExportarDadosRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [];
    }

    public function conta(): User
    {
        /** @var User */
        return $this->user();
    }
}
