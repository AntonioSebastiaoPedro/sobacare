<?php

namespace Modules\Pacientes\Http\Requests\Instituicao;

use Modules\Shared\Http\Requests\ApiRequest;

class ListarPacientesRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return $this->tenant()->has();
    }

    public function rules(): array
    {
        return ['pesquisa' => ['nullable', 'string', 'max:100'], ...$this->paginationRules()];
    }

    public function pesquisa(): ?string
    {
        return $this->nullableString('pesquisa');
    }
}
