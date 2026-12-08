<?php

namespace Modules\Instituicoes\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Modules\Instituicoes\Database\Factories\InstituicaoFactory;
use Modules\Instituicoes\Enums\EstadoInstituicao;
use Modules\Instituicoes\Enums\ModoConectividade;
use Modules\Instituicoes\Enums\Plano;
use Modules\Instituicoes\Enums\TipoInstituicao;

/**
 * Instituição de saúde (tenant).
 *
 * @property string $id
 * @property string $nome
 * @property string $slug
 * @property TipoInstituicao $tipo
 * @property Plano $plano
 * @property ModoConectividade $modo_conectividade
 * @property EstadoInstituicao $estado
 * @property string|null $motivo_estado
 * @property Carbon|null $aprovada_em
 * @property string|null $aprovada_por
 * @property bool $confirmacao_automatica
 * @property int $prazo_confirmacao_horas
 */
#[UseFactory(InstituicaoFactory::class)]
#[Fillable(['nome', 'slug', 'tipo', 'nif', 'email', 'telefone', 'provincia', 'municipio', 'endereco', 'descricao', 'plano', 'modo_conectividade', 'estado', 'motivo_estado', 'aprovada_em', 'aprovada_por', 'confirmacao_automatica', 'prazo_confirmacao_horas'])]
class Instituicao extends Model
{
    /** @use HasFactory<InstituicaoFactory> */
    use HasFactory, HasUuids, SoftDeletes;

    protected $table = 'instituicoes';

    protected function casts(): array
    {
        return [
            'tipo' => TipoInstituicao::class,
            'plano' => Plano::class,
            'modo_conectividade' => ModoConectividade::class,
            'estado' => EstadoInstituicao::class,
            'aprovada_em' => 'datetime',
            'confirmacao_automatica' => 'boolean',
            'prazo_confirmacao_horas' => 'integer',
        ];
    }

    /** @return HasMany<Unidade, $this> */
    public function unidades(): HasMany
    {
        return $this->hasMany(Unidade::class);
    }

    /** @return HasMany<Membro, $this> */
    public function membros(): HasMany
    {
        return $this->hasMany(Membro::class);
    }

    public function isActiva(): bool
    {
        return $this->estado === EstadoInstituicao::Activa;
    }
}
