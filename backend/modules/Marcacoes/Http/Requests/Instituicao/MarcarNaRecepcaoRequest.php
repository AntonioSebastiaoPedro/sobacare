<?php

namespace Modules\Marcacoes\Http\Requests\Instituicao;

use Modules\Marcacoes\Http\Requests\Concerns\DadosNovaMarcacao;
use Modules\Shared\Http\Requests\ApiRequest;

class MarcarNaRecepcaoRequest extends ApiRequest
{
    use DadosNovaMarcacao;

    public function authorize(): bool
    {
        return $this->papelNaInstituicao('admin_instituicao', 'recepcionista');
    }

    public function rules(): array
    {
        return $this->regrasMarcacao();
    }
}
