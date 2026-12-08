<?php

namespace Modules\CorpoClinico\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Especialidade do catálogo global.
 *
 * @property string $id
 * @property string $nome
 * @property string $codigo
 * @property string|null $descricao
 * @property bool $activa
 */
#[Fillable(['nome', 'codigo', 'descricao', 'activa'])]
class Especialidade extends Model
{
    use HasUuids;

    protected $attributes = ['activa' => true];

    protected function casts(): array
    {
        return ['activa' => 'boolean'];
    }
}
