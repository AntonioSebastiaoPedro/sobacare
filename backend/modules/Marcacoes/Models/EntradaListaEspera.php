<?php

namespace Modules\Marcacoes\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Modules\Marcacoes\Enums\Modalidade;

/**
 * @property string $id
 * @property string $user_id
 * @property string $paciente_id
 * @property string $medico_id
 * @property string $especialidade_id
 * @property string $instituicao_id
 * @property Modalidade $modalidade
 * @property Carbon $de
 * @property Carbon $ate
 * @property Carbon|null $ultimo_aviso_em
 * @property Carbon|null $created_at
 */
#[Fillable(['user_id', 'paciente_id', 'medico_id', 'especialidade_id', 'instituicao_id', 'modalidade', 'de', 'ate', 'ultimo_aviso_em'])]
class EntradaListaEspera extends Model
{
    use HasUuids;

    protected $table = 'lista_espera';

    protected function casts(): array
    {
        return ['modalidade' => Modalidade::class, 'de' => 'date', 'ate' => 'date', 'ultimo_aviso_em' => 'datetime'];
    }
}
