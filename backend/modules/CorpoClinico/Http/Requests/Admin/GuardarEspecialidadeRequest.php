<?php

namespace Modules\CorpoClinico\Http\Requests\Admin;

use Illuminate\Validation\Rule;
use Modules\CorpoClinico\DTOs\EspecialidadeData;
use Modules\Shared\Http\Requests\ApiRequest;

class GuardarEspecialidadeRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isSuperAdmin();
    }

    public function rules(): array
    {
        $id = $this->route('especialidade');

        return [
            'nome' => ['required', 'string', 'max:120', Rule::unique('especialidades', 'nome')->ignore($id)],
            'codigo' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9-]+$/', Rule::unique('especialidades', 'codigo')->ignore($id)],
            'descricao' => ['nullable', 'string', 'max:1000'],
            'activa' => ['sometimes', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['codigo' => mb_strtoupper(trim((string) $this->input('codigo')))]);
    }

    public function toDto(): EspecialidadeData
    {
        return new EspecialidadeData(
            nome: $this->string('nome')->trim()->toString(),
            codigo: $this->string('codigo')->toString(),
            descricao: $this->nullableString('descricao'),
            activa: $this->has('activa') ? $this->boolean('activa') : true,
        );
    }
}
