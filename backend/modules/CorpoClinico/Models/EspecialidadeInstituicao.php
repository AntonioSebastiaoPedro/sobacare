<?php

namespace Modules\CorpoClinico\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Shared\Tenancy\BelongsToInstituicao;

/**
 * Especialidade oferecida por uma instituição (gabinete, duração, preçário em Kz).
 *
 * @property string $id
 * @property string $instituicao_id
 * @property string $especialidade_id
 * @property string|null $gabinete
 * @property int $duracao_consulta_min
 * @property string|null $preco
 * @property bool $activa
 * @property Especialidade $especialidade
 */
#[Fillable(['instituicao_id', 'especialidade_id', 'gabinete', 'duracao_consulta_min', 'preco', 'activa'])]
class EspecialidadeInstituicao extends Model
{
    use BelongsToInstituicao, HasUuids;

    protected $table = 'instituicao_especialidades';

    protected $attributes = ['activa' => true, 'duracao_consulta_min' => 30];

    protected function casts(): array
    {
        return ['activa' => 'boolean', 'duracao_consulta_min' => 'integer', 'preco' => 'decimal:2'];
    }

    /** @return BelongsTo<Especialidade, $this> */
    public function especialidade(): BelongsTo
    {
        return $this->belongsTo(Especialidade::class);
    }
}
