<?php

namespace Modules\Marcacoes\Http\Requests\Concerns;

use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;
use Modules\Marcacoes\DTOs\NovaMarcacaoData;
use Modules\Marcacoes\Enums\Modalidade;

trait DadosNovaMarcacao
{
    /** @return array<string, mixed> */
    protected function regrasMarcacao(): array
    {
        return [
            'paciente_id' => ['required', 'uuid'],
            'medico_id' => ['required', 'uuid'],
            'especialidade_id' => ['required', 'uuid'],
            'inicio' => ['required', 'date', 'after:now'],
            'modalidade' => ['required', Rule::enum(Modalidade::class)],
            'observacoes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function toDto(): NovaMarcacaoData
    {
        $chave = trim((string) $this->header('Idempotency-Key'));

        return new NovaMarcacaoData(
            pacienteId: $this->string('paciente_id')->toString(),
            medicoId: $this->string('medico_id')->toString(),
            especialidadeId: $this->string('especialidade_id')->toString(),
            inicio: CarbonImmutable::parse($this->string('inicio')->toString())->setTimezone(config('app.timezone')),
            modalidade: Modalidade::from($this->string('modalidade')->toString()),
            observacoes: $this->nullableString('observacoes'),
            idempotencyKey: $chave !== '' ? mb_substr($chave, 0, 80) : null,
        );
    }

    public function userId(): string
    {
        return (string) $this->user()?->getAuthIdentifier();
    }
}
