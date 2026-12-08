<?php

namespace Modules\CorpoClinico\Http\Requests\Admin;

use Modules\Shared\Http\Requests\ApiRequest;

class ListarEspecialidadesAdminRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isSuperAdmin();
    }

    public function rules(): array
    {
        return ['pesquisa' => ['nullable', 'string', 'max:80']];
    }

    public function pesquisa(): ?string
    {
        return $this->nullableString('pesquisa');
    }
}
