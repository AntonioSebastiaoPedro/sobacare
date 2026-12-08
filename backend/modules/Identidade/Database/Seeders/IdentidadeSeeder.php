<?php

namespace Modules\Identidade\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Identidade\Enums\CanalNotificacao;
use Modules\Identidade\Enums\Papel;
use Modules\Identidade\Models\User;

class IdentidadeSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(['email' => config('sobacare.seed.superadmin_email')], [
            'nome' => 'Root Global',
            'password' => config('sobacare.seed.superadmin_password'),
            'papel' => Papel::SuperAdmin,
            'activo' => true,
            'consentimento_em' => now(),
            'versao_termos' => config('sobacare.versao_termos'),
            'preferencias_notificacao' => CanalNotificacao::defaults(),
            'email_verified_at' => now(),
        ]);

        // Utente de demonstração (maquetas: Paulo Gaspar).
        User::query()->updateOrCreate(['email' => 'paulo.gaspar@sobacare.ao'], [
            'nome' => 'Paulo Domingos Gaspar',
            'telefone' => '+244923451882',
            'password' => 'password',
            'papel' => Papel::Utente,
            'activo' => true,
            'consentimento_em' => now(),
            'versao_termos' => config('sobacare.versao_termos'),
            'preferencias_notificacao' => CanalNotificacao::defaults(),
            'email_verified_at' => now(),
        ]);
    }
}
