<?php

namespace Modules\CorpoClinico\Http\Requests\Instituicao;

use Modules\CorpoClinico\DTOs\FiltroMedicosData;
use Modules\Shared\Http\Requests\ApiRequest;

class ListarMedicosRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return $this->tenant()->has();
    }

    public function rules(): array
    {
        return [
            'pesquisa' => ['nullable', 'string', 'max:100'],
            'especialidade_id' => ['nullable', 'uuid'],
            'unidade_id' => ['nullable', 'uuid'],
            'activo' => ['nullable', 'boolean'],
            ...$this->paginationRules(),
        ];
    }

    public function toDto(): FiltroMedicosData
    {
        return new FiltroMedicosData(
            pesquisa: $this->nullableString('pesquisa'),
            especialidadeId: $this->nullableString('especialidade_id'),
            unidadeId: $this->nullableString('unidade_id') ?? $this->tenant()->unidadeId(),
            activo: $this->has('activo') ? $this->boolean('activo') : null,
            perPage: $this->perPage(),
        );
    }
}
