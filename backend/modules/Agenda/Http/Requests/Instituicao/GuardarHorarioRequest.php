<?php

namespace Modules\Agenda\Http\Requests\Instituicao;

use Illuminate\Validation\Rule;
use Modules\Agenda\DTOs\HorarioData;
use Modules\Agenda\Enums\ModalidadeHorario;
use Modules\Shared\Http\Requests\ApiRequest;

class GuardarHorarioRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return $this->papelNaInstituicao('admin_instituicao');
    }

    public function rules(): array
    {
        return [
            'medico_id' => ['required', 'uuid'],
            'unidade_id' => ['nullable', 'uuid'],
            'dia_semana' => ['required', 'integer', 'between:1,7'],
            'hora_inicio' => ['required', 'date_format:H:i'],
            'hora_fim' => ['required', 'date_format:H:i', 'after:hora_inicio'],
            'duracao_slot_min' => ['required', 'integer', 'in:10,15,20,30,40,45,60,90'],
            'modalidade' => ['required', Rule::enum(ModalidadeHorario::class)],
            'valido_de' => ['nullable', 'date_format:Y-m-d'],
            'valido_ate' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:valido_de'],
            'activo' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return ['hora_fim.after' => 'A hora de fim tem de ser depois da hora de início.'];
    }

    public function toDto(): HorarioData
    {
        return new HorarioData(
            medicoId: $this->string('medico_id')->toString(),
            unidadeId: $this->nullableString('unidade_id'),
            diaSemana: $this->integer('dia_semana'),
            horaInicio: $this->string('hora_inicio')->toString(),
            horaFim: $this->string('hora_fim')->toString(),
            duracaoSlotMin: $this->integer('duracao_slot_min'),
            modalidade: ModalidadeHorario::from($this->string('modalidade')->toString()),
            validoDe: $this->nullableString('valido_de'),
            validoAte: $this->nullableString('valido_ate'),
            activo: $this->has('activo') ? $this->boolean('activo') : true,
        );
    }
}
