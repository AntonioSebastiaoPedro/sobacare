<?php

namespace Modules\Agenda\Http\Requests\Instituicao;

use Modules\Shared\Http\Requests\ApiRequest;

/** Remover um horário ou um bloqueio. */
class RemoverAgendaRequest extends ApiRequest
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
