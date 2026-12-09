<?php

namespace Modules\Pacientes\Http\Requests\Instituicao;

use Modules\Shared\Http\Requests\ApiRequest;

class SugestoesDuplicadosRequest extends ApiRequest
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
