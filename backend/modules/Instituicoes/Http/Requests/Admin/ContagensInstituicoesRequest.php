<?php

namespace Modules\Instituicoes\Http\Requests\Admin;

use Modules\Shared\Http\Requests\ApiRequest;

/** Totais por estado para os separadores da listagem. */
class ContagensInstituicoesRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isSuperAdmin();
    }

    public function rules(): array
    {
        return [];
    }
}
