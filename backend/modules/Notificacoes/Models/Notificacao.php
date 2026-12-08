<?php

namespace Modules\Notificacoes\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $id
 * @property string|null $user_id
 * @property string $canal
 * @property string $destino
 * @property string $tipo
 * @property string|null $referencia_id
 * @property string $estado
 * @property string|null $erro
 */
#[Fillable(['user_id', 'canal', 'destino', 'tipo', 'referencia_id', 'estado', 'erro'])]
class Notificacao extends Model
{
    use HasUuids;

    protected $table = 'notificacoes';
}
