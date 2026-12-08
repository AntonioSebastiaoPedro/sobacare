<?php

namespace Modules\Agenda\Http\Requests\Instituicao;

use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;
use Modules\Agenda\DTOs\ExcepcaoCalendarioData;
use Modules\Agenda\Models\ExcepcaoCalendario;
use Modules\Shared\Http\Requests\ApiRequest;

/** A instituição fecha num dia útil ou abre num feriado nacional. */
class MarcarDiaRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return $this->papelNaInstituicao('admin_instituicao');
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['data' => $this->route('data')]);
    }

    public function rules(): array
    {
        return [
            'data' => ['required', 'date_format:Y-m-d'],
            'tipo' => ['required', Rule::in([ExcepcaoCalendario::FECHA, ExcepcaoCalendario::ABRE])],
            'motivo' => ['nullable', 'string', 'max:160'],
        ];
    }

    public function toDto(): ExcepcaoCalendarioData
    {
        return new ExcepcaoCalendarioData(
            data: CarbonImmutable::parse($this->string('data')->toString())->startOfDay(),
            tipo: $this->string('tipo')->toString(),
            motivo: $this->nullableString('motivo'),
        );
    }
}
