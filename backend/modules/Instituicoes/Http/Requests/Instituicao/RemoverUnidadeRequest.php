<?php

namespace Modules\Instituicoes\Http\Requests\Instituicao;

use Modules\Shared\Http\Requests\ApiRequest;

class RemoverUnidadeRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return $this->papelNaInstituicao('admin_instituicao');
    }

    public function rules(): array
    {
        return [];
    }
}
