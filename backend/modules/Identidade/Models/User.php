<?php

namespace Modules\Identidade\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Modules\Identidade\Database\Factories\UserFactory;
use Modules\Identidade\Enums\Papel;

/**
 * @property string $id
 * @property string $nome
 * @property string $email
 * @property string|null $telefone
 * @property Papel $papel
 * @property bool $activo
 * @property array<string, bool>|null $preferencias_notificacao
 */
#[UseFactory(UserFactory::class)]
#[Fillable(['nome', 'email', 'telefone', 'password', 'papel', 'activo', 'consentimento_em', 'versao_termos', 'preferencias_notificacao', 'idioma', 'ultimo_acesso_em'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasUuids, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'consentimento_em' => 'datetime',
            'ultimo_acesso_em' => 'datetime',
            'password' => 'hashed',
            'papel' => Papel::class,
            'activo' => 'boolean',
            'preferencias_notificacao' => 'array',
        ];
    }

    public function isSuperAdmin(): bool
    {
        return $this->papel === Papel::SuperAdmin;
    }
}
