<?php

namespace Modules\Marcacoes\Http\Requests\Instituicao;

use Modules\Shared\Http\Requests\ApiRequest;

class UltimasConsultasRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return $this->tenant()->has();
    }

    public function rules(): array
    {
        return [
            'pacientes' => ['required', 'array', 'max:100'],
            'pacientes.*' => ['uuid'],
        ];
    }

    /** @return list<string> */
    public function pacienteIds(): array
    {
        return array_values(array_map('strval', (array) $this->input('pacientes', [])));
    }
}
