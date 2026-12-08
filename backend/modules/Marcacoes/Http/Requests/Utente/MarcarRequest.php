<?php

namespace Modules\Marcacoes\Http\Requests\Utente;

use Modules\Marcacoes\Http\Requests\Concerns\DadosNovaMarcacao;
use Modules\Shared\Http\Requests\ApiRequest;

class MarcarRequest extends ApiRequest
{
    use DadosNovaMarcacao;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return $this->regrasMarcacao();
    }
}
