<?php

namespace Modules\Identidade\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Modules\Identidade\Enums\CanalNotificacao;
use Modules\Identidade\Enums\Papel;
use Modules\Identidade\Models\User;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected $model = User::class;

    protected static ?string $password;

    public function definition(): array
    {
        return [
            'nome' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'telefone' => '+2449'.fake()->unique()->numerify('########'),
            'password' => static::$password ??= 'password',
            'papel' => Papel::Utente,
            'activo' => true,
            'consentimento_em' => now(),
            'versao_termos' => '1.0',
            'preferencias_notificacao' => CanalNotificacao::defaults(),
            'email_verified_at' => now(),
            'remember_token' => Str::random(10),
        ];
    }

    public function staff(): static
    {
        return $this->state(['papel' => Papel::Staff]);
    }

    public function superAdmin(): static
    {
        return $this->state(['papel' => Papel::SuperAdmin]);
    }

    public function inactivo(): static
    {
        return $this->state(['activo' => false]);
    }
}
