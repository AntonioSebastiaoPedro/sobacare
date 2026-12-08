<?php

namespace Modules\Relatorios\Http\Requests\Instituicao;

use Modules\Relatorios\Http\Requests\Concerns\PedePeriodo;
use Modules\Shared\Http\Requests\ApiRequest;

/** Relatório e exportação da instituição: reservados à administração. */
class RelatorioInstituicaoRequest extends ApiRequest
{
    use PedePeriodo;

    public function authorize(): bool
    {
        return $this->papelNaInstituicao('admin_instituicao');
    }

    public function rules(): array
    {
        return $this->regrasPeriodo();
    }
}
