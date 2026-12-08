<?php

namespace Modules\Instituicoes\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Instituicoes\Enums\PapelMembro;
use Modules\Shared\Tenancy\BelongsToInstituicao;

/**
 * Pertença de um utilizador (staff) a uma instituição.
 *
 * @property string $id
 * @property string $instituicao_id
 * @property string $user_id
 * @property PapelMembro $papel
 * @property string|null $unidade_id
 * @property bool $activo
 */
#[Fillable(['instituicao_id', 'user_id', 'papel', 'unidade_id', 'activo'])]
class Membro extends Model
{
    use BelongsToInstituicao, HasUuids;

    protected $table = 'instituicao_membros';

    protected $attributes = ['activo' => true];

    protected function casts(): array
    {
        return ['papel' => PapelMembro::class, 'activo' => 'boolean'];
    }

    /** @return BelongsTo<Instituicao, $this> */
    public function instituicao(): BelongsTo
    {
        return $this->belongsTo(Instituicao::class);
    }

    /** @return BelongsTo<Unidade, $this> */
    public function unidade(): BelongsTo
    {
        return $this->belongsTo(Unidade::class);
    }
}
