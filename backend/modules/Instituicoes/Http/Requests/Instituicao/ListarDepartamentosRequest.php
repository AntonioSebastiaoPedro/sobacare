<?php

namespace Modules\Instituicoes\Http\Requests\Instituicao;

use Modules\Shared\Http\Requests\ApiRequest;

class ListarDepartamentosRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return $this->tenant()->has();
    }

    public function rules(): array
    {
        return ['unidade_id' => ['nullable', 'uuid']];
    }

    public function unidadeId(): ?string
    {
        return $this->nullableString('unidade_id');
    }
}
