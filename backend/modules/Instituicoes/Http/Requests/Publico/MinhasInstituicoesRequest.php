<?php

namespace Modules\Instituicoes\Http\Requests\Publico;

use Modules\Shared\Http\Requests\ApiRequest;

/** Instituições do utilizador autenticado (para escolher o contexto do portal). */
class MinhasInstituicoesRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [];
    }
}
