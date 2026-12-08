<?php

namespace Modules\Marcacoes\Http\Requests\Utente;

use Carbon\CarbonImmutable;
use Modules\Shared\Http\Requests\ApiRequest;

class ReagendarMinhaMarcacaoRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return ['inicio' => ['required', 'date', 'after:now']];
    }

    public function inicio(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->string('inicio')->toString())->setTimezone(config('app.timezone'));
    }

    public function userId(): string
    {
        return (string) $this->user()?->getAuthIdentifier();
    }
}
