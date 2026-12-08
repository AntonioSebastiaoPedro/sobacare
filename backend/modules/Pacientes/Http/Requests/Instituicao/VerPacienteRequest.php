<?php

namespace Modules\Pacientes\Http\Requests\Instituicao;

use Modules\Shared\Http\Requests\ApiRequest;

/** Ficha de um paciente ou estatísticas do registo central. */
class VerPacienteRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return $this->tenant()->has();
    }

    public function rules(): array
    {
        return [];
    }
}
