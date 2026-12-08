<?php

namespace Modules\Marcacoes\Http\Requests\Utente;

use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;
use Modules\Marcacoes\DTOs\NovaEntradaEsperaData;
use Modules\Marcacoes\Enums\Modalidade;
use Modules\Shared\Http\Requests\ApiRequest;

class InscreverListaEsperaRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'paciente_id' => ['required', 'uuid'],
            'medico_id' => ['required', 'uuid'],
            'especialidade_id' => ['required', 'uuid'],
            'modalidade' => ['required', Rule::enum(Modalidade::class)],
            'de' => ['nullable', 'date_format:Y-m-d'],
            'ate' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    public function toDto(): NovaEntradaEsperaData
    {
        $de = $this->filled('de') ? CarbonImmutable::parse($this->string('de')->toString()) : CarbonImmutable::today();

        return new NovaEntradaEsperaData(
            pacienteId: $this->string('paciente_id')->toString(),
            medicoId: $this->string('medico_id')->toString(),
            especialidadeId: $this->string('especialidade_id')->toString(),
            modalidade: Modalidade::from($this->string('modalidade')->toString()),
            de: $de->startOfDay(),
            ate: $this->filled('ate') ? CarbonImmutable::parse($this->string('ate')->toString())->startOfDay() : $de->addDays(30)->startOfDay(),
        );
    }

    public function userId(): string
    {
        return (string) $this->user()?->getAuthIdentifier();
    }
}
