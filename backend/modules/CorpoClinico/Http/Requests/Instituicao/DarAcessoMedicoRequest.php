<?php

namespace Modules\CorpoClinico\Http\Requests\Instituicao;

use Modules\Shared\Http\Requests\ApiRequest;

class DarAcessoMedicoRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return $this->papelNaInstituicao('admin_instituicao');
    }

    public function rules(): array
    {
        return ['email' => ['required', 'email:rfc', 'max:160']];
    }

    public function email(): string
    {
        return mb_strtolower(trim($this->string('email')->toString()));
    }
}
