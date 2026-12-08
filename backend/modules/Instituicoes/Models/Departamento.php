<?php

namespace Modules\Instituicoes\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Shared\Tenancy\BelongsToInstituicao;

/**
 * @property string $id
 * @property string $instituicao_id
 * @property string|null $unidade_id
 * @property string $nome
 * @property bool $activo
 */
#[Fillable(['instituicao_id', 'unidade_id', 'nome', 'categoria', 'responsavel', 'descricao', 'activo'])]
class Departamento extends Model
{
    use BelongsToInstituicao, HasUuids;

    protected $attributes = ['activo' => true];

    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }

    /** @return BelongsTo<Unidade, $this> */
    public function unidade(): BelongsTo
    {
        return $this->belongsTo(Unidade::class);
    }
}
