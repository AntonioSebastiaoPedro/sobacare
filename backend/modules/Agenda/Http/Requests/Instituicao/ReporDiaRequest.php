<?php

namespace Modules\Agenda\Http\Requests\Instituicao;

use Carbon\CarbonImmutable;
use Modules\Shared\Http\Requests\ApiRequest;

/** Desfaz a excepção do dia (volta ao calendário nacional). */
class ReporDiaRequest extends ApiRequest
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
        return ['data' => ['required', 'date_format:Y-m-d']];
    }

    public function dia(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->string('data')->toString())->startOfDay();
    }
}
