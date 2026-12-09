<?php

namespace Modules\Pacientes\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Modules\Pacientes\Database\Factories\PacienteFactory;

/**
 * @property string $id
 * @property string $processo
 * @property string|null $user_id
 * @property string|null $titular_id
 * @property string|null $parentesco
 * @property string $nome
 * @property string|null $bi
 * @property Carbon|null $data_nascimento
 * @property string|null $sexo
 * @property string|null $telefone
 * @property string|null $email
 * @property string|null $convenio
 * @property string|null $registado_por_instituicao_id
 * @property string|null $fundido_em_id
 */
#[UseFactory(PacienteFactory::class)]
#[Fillable(['processo', 'user_id', 'titular_id', 'parentesco', 'nome', 'bi', 'data_nascimento', 'sexo', 'telefone', 'email', 'convenio', 'registado_por_instituicao_id', 'fundido_em_id'])]
class Paciente extends Model
{
    /** @use HasFactory<PacienteFactory> */
    use HasFactory, HasUuids, SoftDeletes;

    protected function casts(): array
    {
        return ['data_nascimento' => 'date'];
    }

    /** @return BelongsTo<Paciente, $this> */
    public function titular(): BelongsTo
    {
        return $this->belongsTo(self::class, 'titular_id')->withTrashed();
    }

    /** @return HasMany<Paciente, $this> */
    public function dependentes(): HasMany
    {
        return $this->hasMany(self::class, 'titular_id');
    }
}
