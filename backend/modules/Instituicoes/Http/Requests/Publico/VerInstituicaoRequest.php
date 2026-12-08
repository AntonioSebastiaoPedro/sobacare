<?php

namespace Modules\Instituicoes\Http\Requests\Publico;

use Modules\Shared\Http\Requests\ApiRequest;

/** Página pública de uma instituição activa. */
class VerInstituicaoRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [];
    }
}
