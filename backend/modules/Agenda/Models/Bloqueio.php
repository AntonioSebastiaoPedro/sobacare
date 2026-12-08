<?php

namespace Modules\Agenda\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Modules\Shared\Tenancy\BelongsToInstituicao;

/**
 * @property string $id
 * @property string $instituicao_id
 * @property string $medico_id
 * @property Carbon $inicio
 * @property Carbon $fim
 * @property string|null $motivo
 */
#[Fillable(['instituicao_id', 'medico_id', 'inicio', 'fim', 'motivo'])]
class Bloqueio extends Model
{
    use BelongsToInstituicao, HasUuids;

    protected function casts(): array
    {
        return ['inicio' => 'datetime', 'fim' => 'datetime'];
    }
}
