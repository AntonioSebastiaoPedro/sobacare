<?php

namespace Modules\CorpoClinico\Http\Requests\Admin;

use Modules\CorpoClinico\DTOs\FiltroMedicosData;
use Modules\Shared\Http\Requests\ApiRequest;

class ListarMedicosAdminRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isSuperAdmin();
    }

    public function rules(): array
    {
        return [
            'pesquisa' => ['nullable', 'string', 'max:100'],
            'especialidade_id' => ['nullable', 'uuid'],
            'instituicao_id' => ['nullable', 'uuid'],
            'activo' => ['nullable', 'boolean'],
            ...$this->paginationRules(),
        ];
    }

    public function toDto(): FiltroMedicosData
    {
        return new FiltroMedicosData(
            pesquisa: $this->nullableString('pesquisa'),
            especialidadeId: $this->nullableString('especialidade_id'),
            activo: $this->has('activo') ? $this->boolean('activo') : null,
            instituicaoId: $this->nullableString('instituicao_id'),
            perPage: $this->perPage(),
        );
    }
}
