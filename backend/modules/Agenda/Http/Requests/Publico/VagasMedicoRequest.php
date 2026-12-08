<?php

namespace Modules\Agenda\Http\Requests\Publico;

use Modules\Agenda\Http\Requests\Concerns\PedeUmPeriodo;
use Modules\Shared\Http\Requests\ApiRequest;

class VagasMedicoRequest extends ApiRequest
{
    use PedeUmPeriodo;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return $this->regrasPeriodo();
    }
}
