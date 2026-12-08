<?php

namespace Modules\Agenda\Http\Requests\Instituicao;

use Modules\Shared\Http\Requests\ApiRequest;

class VerCalendarioRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return $this->tenant()->has();
    }

    public function rules(): array
    {
        return ['ano' => ['nullable', 'integer', 'min:2020', 'max:2100']];
    }

    public function ano(): int
    {
        return $this->filled('ano') ? $this->integer('ano') : (int) now()->year;
    }
}
