<?php

namespace Modules\Suporte\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $ticket_id
 * @property string $autor_id
 * @property bool $do_suporte
 * @property string $corpo
 * @property Carbon $created_at
 */
#[Fillable(['ticket_id', 'autor_id', 'do_suporte', 'corpo', 'created_at'])]
class MensagemTicket extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    protected $table = 'ticket_mensagens';

    protected function casts(): array
    {
        return ['do_suporte' => 'boolean', 'created_at' => 'datetime'];
    }
}
