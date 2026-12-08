<?php

namespace Modules\Instituicoes\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Instituicoes\Database\Factories\UnidadeFactory;
use Modules\Shared\Tenancy\BelongsToInstituicao;

/**
 * Unidade / sede / polo de uma instituição.
 *
 * @property string $id
 * @property string $instituicao_id
 * @property string $nome
 * @property bool $principal
 * @property bool $activa
 */
#[UseFactory(UnidadeFactory::class)]
#[Fillable(['instituicao_id', 'nome', 'provincia', 'municipio', 'endereco', 'telefone', 'principal', 'activa'])]
class Unidade extends Model
{
    /** @use HasFactory<UnidadeFactory> */
    use BelongsToInstituicao, HasFactory, HasUuids;

    protected $attributes = ['principal' => false, 'activa' => true];

    protected function casts(): array
    {
        return ['principal' => 'boolean', 'activa' => 'boolean'];
    }

    /** @return BelongsTo<Instituicao, $this> */
    public function instituicao(): BelongsTo
    {
        return $this->belongsTo(Instituicao::class);
    }
}
