<?php

namespace Modules\Marcacoes\Http\Requests\Instituicao;

use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;
use Modules\Marcacoes\DTOs\FiltroMarcacoesData;
use Modules\Marcacoes\Enums\EstadoMarcacao;
use Modules\Shared\Http\Requests\ApiRequest;

class ListarMarcacoesRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return $this->tenant()->has();
    }

    public function rules(): array
    {
        return [
            'data' => ['nullable', 'date_format:Y-m-d'],
            'de' => ['nullable', 'date_format:Y-m-d'],
            'ate' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:de'],
            'medico_id' => ['nullable', 'uuid'],
            'paciente_id' => ['nullable', 'uuid'],
            'estado' => ['nullable', Rule::enum(EstadoMarcacao::class)],
            ...$this->paginationRules(),
        ];
    }

    public function toDto(): FiltroMarcacoesData
    {
        $de = $this->filled('data') ? $this->string('data')->toString() : $this->nullableString('de');
        $ate = $this->filled('data') ? $this->string('data')->toString() : $this->nullableString('ate');

        return new FiltroMarcacoesData(
            de: $de ? CarbonImmutable::parse($de)->startOfDay() : null,
            ate: $ate ? CarbonImmutable::parse($ate)->endOfDay() : null,
            medicoId: $this->nullableString('medico_id'),
            unidadeId: $this->tenant()->unidadeId(),
            estados: $this->filled('estado') ? [$this->string('estado')->toString()] : null,
            maisRecentesPrimeiro: $this->filled('paciente_id'),
            perPage: $this->perPage(),
            pacienteId: $this->nullableString('paciente_id'),
        );
    }
}
