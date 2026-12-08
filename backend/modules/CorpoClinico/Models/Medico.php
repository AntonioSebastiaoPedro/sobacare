<?php

namespace Modules\CorpoClinico\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Modules\CorpoClinico\Database\Factories\MedicoFactory;
use Modules\CorpoClinico\Enums\Vinculo;
use Modules\Shared\Tenancy\BelongsToInstituicao;

/**
 * @property string $id
 * @property string $instituicao_id
 * @property string|null $user_id
 * @property string|null $unidade_id
 * @property string $nome
 * @property string|null $email
 * @property string|null $telefone
 * @property string|null $numero_ordem
 * @property Vinculo $vinculo
 * @property bool $aceita_teleconsulta
 * @property bool $activo
 * @property Collection<int, Especialidade> $especialidades
 */
#[UseFactory(MedicoFactory::class)]
#[Fillable(['instituicao_id', 'user_id', 'unidade_id', 'nome', 'numero_ordem', 'vinculo', 'email', 'telefone', 'apresentacao', 'aceita_teleconsulta', 'activo'])]
class Medico extends Model
{
    /** @use HasFactory<MedicoFactory> */
    use BelongsToInstituicao, HasFactory, HasUuids;

    protected $attributes = ['activo' => true, 'aceita_teleconsulta' => false];

    protected function casts(): array
    {
        return ['vinculo' => Vinculo::class, 'activo' => 'boolean', 'aceita_teleconsulta' => 'boolean'];
    }

    /** @return BelongsToMany<Especialidade, $this> */
    public function especialidades(): BelongsToMany
    {
        return $this->belongsToMany(Especialidade::class, 'medico_especialidade')->orderBy('nome');
    }
}
