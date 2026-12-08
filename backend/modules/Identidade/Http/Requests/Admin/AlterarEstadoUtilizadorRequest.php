<?php

namespace Modules\Identidade\Http\Requests\Admin;

use Modules\Identidade\Models\User;
use Modules\Shared\Http\Requests\ApiRequest;

class AlterarEstadoUtilizadorRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isSuperAdmin();
    }

    public function rules(): array
    {
        return ['activo' => ['required', 'boolean']];
    }

    /** Utilizador alvo (route model binding em {utilizador}). */
    public function alvo(): User
    {
        /** @var User */
        return $this->route('utilizador');
    }

    public function admin(): User
    {
        /** @var User */
        return $this->user();
    }
}
