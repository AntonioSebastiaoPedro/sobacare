<?php

namespace Modules\Agenda\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Modules\Shared\Tenancy\BelongsToInstituicao;

/**
 * A instituição fecha num dia útil (encerramento) ou abre num feriado nacional.
 *
 * @property string $id
 * @property string $instituicao_id
 * @property Carbon $data
 * @property string $tipo fecha | abre
 * @property string|null $motivo
 */
#[Fillable(['instituicao_id', 'data', 'tipo', 'motivo'])]
class ExcepcaoCalendario extends Model
{
    use BelongsToInstituicao, HasUuids;

    public const FECHA = 'fecha';

    public const ABRE = 'abre';

    protected $table = 'calendario_excepcoes';

    protected function casts(): array
    {
        return ['data' => 'date'];
    }
}
