<?php

namespace Modules\Suporte\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Modules\Suporte\Enums\CategoriaTicket;
use Modules\Suporte\Enums\EstadoTicket;

/**
 * @property string $id
 * @property string $codigo
 * @property string $autor_id
 * @property string $origem
 * @property string $assunto
 * @property CategoriaTicket $categoria
 * @property EstadoTicket $estado
 * @property Carbon|null $ultima_mensagem_em
 * @property Collection<int, MensagemTicket> $mensagens
 */
#[Fillable(['codigo', 'autor_id', 'origem', 'assunto', 'categoria', 'estado', 'ultima_mensagem_em'])]
class Ticket extends Model
{
    use HasUuids;

    protected function casts(): array
    {
        return ['categoria' => CategoriaTicket::class, 'estado' => EstadoTicket::class, 'ultima_mensagem_em' => 'datetime'];
    }

    /** @return HasMany<MensagemTicket, $this> */
    public function mensagens(): HasMany
    {
        return $this->hasMany(MensagemTicket::class)->orderBy('created_at');
    }
}
