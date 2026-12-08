<?php

namespace Modules\Marcacoes\Http\Requests\Instituicao;

use Carbon\CarbonImmutable;
use Modules\Shared\Http\Requests\ApiRequest;

class ResumoDiaRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return $this->tenant()->has();
    }

    public function rules(): array
    {
        return ['data' => ['nullable', 'date_format:Y-m-d']];
    }

    public function dia(): CarbonImmutable
    {
        return $this->filled('data') ? CarbonImmutable::parse($this->string('data')->toString()) : CarbonImmutable::today();
    }
}
