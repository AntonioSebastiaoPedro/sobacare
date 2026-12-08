<?php

namespace Modules\Instituicoes\Http\Requests\Admin;

use Illuminate\Validation\Rule;
use Modules\Instituicoes\DTOs\FiltroInstituicoesData;
use Modules\Instituicoes\Enums\EstadoInstituicao;
use Modules\Instituicoes\Enums\ModoConectividade;
use Modules\Instituicoes\Enums\Plano;
use Modules\Instituicoes\Enums\TipoInstituicao;
use Modules\Shared\Http\Requests\ApiRequest;

class ListarInstituicoesRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isSuperAdmin();
    }

    public function rules(): array
    {
        return [
            'pesquisa' => ['nullable', 'string', 'max:100'],
            'estado' => ['nullable', Rule::enum(EstadoInstituicao::class)],
            'plano' => ['nullable', Rule::enum(Plano::class)],
            'modo' => ['nullable', Rule::enum(ModoConectividade::class)],
            'tipo' => ['nullable', Rule::enum(TipoInstituicao::class)],
            'provincia' => ['nullable', Rule::in(config('sobacare.provincias'))],
            ...$this->paginationRules(),
        ];
    }

    public function toDto(): FiltroInstituicoesData
    {
        return new FiltroInstituicoesData(
            pesquisa: $this->nullableString('pesquisa'),
            estado: $this->nullableString('estado'),
            plano: $this->nullableString('plano'),
            modo: $this->nullableString('modo'),
            tipo: $this->nullableString('tipo'),
            provincia: $this->nullableString('provincia'),
            perPage: $this->perPage(),
        );
    }
}
