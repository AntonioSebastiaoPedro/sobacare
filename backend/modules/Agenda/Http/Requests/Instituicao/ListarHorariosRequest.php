<?php

namespace Modules\Agenda\Http\Requests\Instituicao;

use Modules\Shared\Http\Requests\ApiRequest;

/** Horários ou bloqueios da instituição, opcionalmente de um médico. */
class ListarHorariosRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return $this->tenant()->has();
    }

    public function rules(): array
    {
        return ['medico_id' => ['nullable', 'uuid']];
    }

    public function medicoId(): ?string
    {
        return $this->nullableString('medico_id');
    }
}
