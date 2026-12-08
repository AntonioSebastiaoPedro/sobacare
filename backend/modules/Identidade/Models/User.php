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
 * @property \Illuminate\Support\Carbon|null $consentimento_em
 * @property \Illuminate\Support\Carbon|null $ultimo_acesso_em
 */
#[UseFactory(UserFactory::class)]
#[Fillable(['nome', 'email', 'telefone', 'password', 'papel', 'activo', 'consentimento_em', 'versao_termos', 'preferencias_notificacao', 'idioma', 'ultimo_acesso_em'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasUuids, Notifiable;

    /** Os mesmos valores por omissão da migração (o modelo acabado de criar não os relê da BD). */
    protected $attributes = [
        'activo' => true,
        'idioma' => 'pt',
    ];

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
