<?php

namespace Modules\CorpoClinico\Http\Requests\Publico;

use Modules\Shared\Http\Requests\ApiRequest;

/** Catálogo de especialidades activas (pesquisa dos utentes e escolha no portal da instituição). */
class ListarEspecialidadesRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['pesquisa' => ['nullable', 'string', 'max:80']];
    }

    public function pesquisa(): ?string
    {
        return $this->nullableString('pesquisa');
    }
}
