<?php

namespace Modules\CorpoClinico\Http\Requests\Publico;

use Illuminate\Validation\Rule;
use Modules\CorpoClinico\DTOs\FiltroMedicosData;
use Modules\Shared\Http\Requests\ApiRequest;

class PesquisarMedicosRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'pesquisa' => ['nullable', 'string', 'max:100'],
            'especialidade_id' => ['nullable', 'uuid'],
            'instituicao_id' => ['nullable', 'uuid'],
            'provincia' => ['nullable', Rule::in(config('sobacare.provincias'))],
            'teleconsulta' => ['nullable', 'boolean'],
            ...$this->paginationRules(),
        ];
    }

    public function toDto(): FiltroMedicosData
    {
        return new FiltroMedicosData(
            pesquisa: $this->nullableString('pesquisa'),
            especialidadeId: $this->nullableString('especialidade_id'),
            instituicaoId: $this->nullableString('instituicao_id'),
            teleconsulta: $this->boolean('teleconsulta') ?: null,
            perPage: $this->perPage(),
        );
    }

    public function provincia(): ?string
    {
        return $this->nullableString('provincia');
    }
}
