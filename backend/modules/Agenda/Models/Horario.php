<?php

namespace Modules\Agenda\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Modules\Agenda\Enums\ModalidadeHorario;
use Modules\Shared\Tenancy\BelongsToInstituicao;

/**
 * @property string $id
 * @property string $instituicao_id
 * @property string $medico_id
 * @property string|null $unidade_id
 * @property int $dia_semana
 * @property string $hora_inicio
 * @property string $hora_fim
 * @property int $duracao_slot_min
 * @property ModalidadeHorario $modalidade
 * @property Carbon|null $valido_de
 * @property Carbon|null $valido_ate
 * @property bool $activo
 */
#[Fillable(['instituicao_id', 'medico_id', 'unidade_id', 'dia_semana', 'hora_inicio', 'hora_fim', 'duracao_slot_min', 'modalidade', 'valido_de', 'valido_ate', 'activo'])]
class Horario extends Model
{
    use BelongsToInstituicao, HasUuids;

    protected $attributes = ['activo' => true, 'duracao_slot_min' => 30];

    protected function casts(): array
    {
        return [
            'dia_semana' => 'integer',
            'duracao_slot_min' => 'integer',
            'modalidade' => ModalidadeHorario::class,
            'valido_de' => 'date',
            'valido_ate' => 'date',
            'activo' => 'boolean',
        ];
    }
}
