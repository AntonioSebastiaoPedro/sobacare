<?php

namespace Modules\Agenda\Http\Requests\Instituicao;

use Modules\Agenda\Http\Requests\Concerns\PedeUmPeriodo;
use Modules\Shared\Http\Requests\ApiRequest;

class VagasInstituicaoRequest extends ApiRequest
{
    use PedeUmPeriodo;

    public function authorize(): bool
    {
        return $this->tenant()->has();
    }

    public function rules(): array
    {
        return ['medico_id' => ['required', 'uuid'], ...$this->regrasPeriodo()];
    }

    public function medicoId(): string
    {
        return $this->string('medico_id')->toString();
    }
}
