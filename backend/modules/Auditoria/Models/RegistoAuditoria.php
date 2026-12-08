<?php

namespace Modules\Auditoria\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $accao
 * @property string $modulo
 * @property string|null $actor_id
 * @property string|null $actor_nome
 * @property string|null $instituicao_id
 * @property string|null $alvo_tipo
 * @property string|null $alvo_id
 * @property string $descricao
 * @property array<string, mixed>|null $dados
 * @property string|null $ip
 * @property Carbon $created_at
 */
#[Fillable(['accao', 'modulo', 'actor_id', 'actor_nome', 'instituicao_id', 'alvo_tipo', 'alvo_id', 'descricao', 'dados', 'ip', 'created_at'])]
class RegistoAuditoria extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    protected $table = 'auditoria';

    protected function casts(): array
    {
        return ['dados' => 'array', 'created_at' => 'datetime'];
    }
}
