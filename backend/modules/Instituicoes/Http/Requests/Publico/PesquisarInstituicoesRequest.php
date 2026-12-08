<?php

namespace Modules\Instituicoes\Http\Requests\Publico;

use Illuminate\Validation\Rule;
use Modules\Instituicoes\DTOs\FiltroInstituicoesData;
use Modules\Instituicoes\Enums\TipoInstituicao;
use Modules\Shared\Http\Requests\ApiRequest;

class PesquisarInstituicoesRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'pesquisa' => ['nullable', 'string', 'max:100'],
            'tipo' => ['nullable', Rule::enum(TipoInstituicao::class)],
            'provincia' => ['nullable', Rule::in(config('sobacare.provincias'))],
            ...$this->paginationRules(),
        ];
    }

    public function toDto(): FiltroInstituicoesData
    {
        return new FiltroInstituicoesData(
            pesquisa: $this->nullableString('pesquisa'),
            tipo: $this->nullableString('tipo'),
            provincia: $this->nullableString('provincia'),
            perPage: $this->perPage(),
        );
    }
}
