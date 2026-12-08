<?php

namespace Modules\Marcacoes\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Modules\Marcacoes\Enums\Canal;
use Modules\Marcacoes\Enums\EstadoMarcacao;
use Modules\Marcacoes\Enums\Modalidade;
use Modules\Shared\Tenancy\BelongsToInstituicao;

/**
 * Consulta marcada.
 *
 * @property string $id
 * @property string $codigo
 * @property string $instituicao_id
 * @property string|null $unidade_id
 * @property string $medico_id
 * @property string $especialidade_id
 * @property string $paciente_id
 * @property string|null $marcado_por
 * @property Canal $canal
 * @property Carbon $inicio
 * @property Carbon $fim
 * @property Modalidade $modalidade
 * @property EstadoMarcacao $estado
 * @property string|null $observacoes
 * @property Carbon|null $confirmada_em
 * @property Carbon|null $cancelada_em
 * @property string|null $cancelada_por
 * @property string|null $motivo_cancelamento
 * @property string|null $reagendada_de_id
 * @property Carbon|null $lembrete_enviado_em
 */
#[Fillable(['codigo', 'instituicao_id', 'unidade_id', 'medico_id', 'especialidade_id', 'paciente_id', 'marcado_por', 'canal', 'inicio', 'fim', 'modalidade', 'estado', 'observacoes', 'confirmada_em', 'cancelada_em', 'cancelada_por', 'motivo_cancelamento', 'reagendada_de_id', 'lembrete_enviado_em', 'idempotency_key'])]
class Marcacao extends Model
{
    use BelongsToInstituicao, HasUuids;

    protected $table = 'marcacoes';

    protected function casts(): array
    {
        return [
            'canal' => Canal::class,
            'modalidade' => Modalidade::class,
            'estado' => EstadoMarcacao::class,
            'inicio' => 'datetime',
            'fim' => 'datetime',
            'confirmada_em' => 'datetime',
            'cancelada_em' => 'datetime',
            'lembrete_enviado_em' => 'datetime',
        ];
    }
}
