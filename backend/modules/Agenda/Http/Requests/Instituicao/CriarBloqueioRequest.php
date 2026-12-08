<?php

namespace Modules\Agenda\Http\Requests\Instituicao;

use Carbon\CarbonImmutable;
use Modules\Agenda\DTOs\BloqueioData;
use Modules\Shared\Http\Requests\ApiRequest;

class CriarBloqueioRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return $this->papelNaInstituicao('admin_instituicao', 'recepcionista');
    }

    public function rules(): array
    {
        return [
            'medico_id' => ['required', 'uuid'],
            'inicio' => ['required', 'date'],
            'fim' => ['required', 'date', 'after:inicio'],
            'motivo' => ['nullable', 'string', 'max:160'],
        ];
    }

    public function toDto(): BloqueioData
    {
        return new BloqueioData(
            medicoId: $this->string('medico_id')->toString(),
            inicio: CarbonImmutable::parse($this->string('inicio')->toString()),
            fim: CarbonImmutable::parse($this->string('fim')->toString()),
            motivo: $this->nullableString('motivo'),
        );
    }
}
