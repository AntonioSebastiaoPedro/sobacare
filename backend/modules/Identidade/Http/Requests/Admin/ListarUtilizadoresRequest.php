<?php

namespace Modules\Identidade\Http\Requests\Admin;

use Illuminate\Validation\Rule;
use Modules\Identidade\DTOs\FiltroUtilizadoresData;
use Modules\Identidade\Enums\Papel;
use Modules\Shared\Http\Requests\ApiRequest;

class ListarUtilizadoresRequest extends ApiRequest
{
    /** O acesso ao portal admin já é garantido pelo middleware role:super_admin. */
    public function authorize(): bool
    {
        return (bool) $this->user()?->isSuperAdmin();
    }

    public function rules(): array
    {
        return [
            'pesquisa' => ['nullable', 'string', 'max:100'],
            'papel' => ['nullable', Rule::enum(Papel::class)],
            'activo' => ['nullable', 'boolean'],
            ...$this->paginationRules(),
        ];
    }

    public function toDto(): FiltroUtilizadoresData
    {
        return new FiltroUtilizadoresData(
            pesquisa: $this->input('pesquisa'),
            papel: $this->input('papel'),
            activo: $this->has('activo') ? $this->boolean('activo') : null,
            perPage: $this->perPage(),
        );
    }
}
