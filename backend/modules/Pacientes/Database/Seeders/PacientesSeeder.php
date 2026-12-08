<?php

namespace Modules\Pacientes\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Identidade\Contracts\UserDirectory;
use Modules\Pacientes\DTOs\NovoPacienteData;
use Modules\Pacientes\Services\PacienteService;

/** Ficha do utente de demonstração (o registo normal cria-a pelo evento UtenteRegistado). */
class PacientesSeeder extends Seeder
{
    public function __construct(
        private readonly UserDirectory $users,
        private readonly PacienteService $pacientes,
    ) {}

    public function run(): void
    {
        $paulo = $this->users->findByEmail('paulo.gaspar@sobacare.ao');
        if ($paulo) {
            $this->pacientes->criarFichaDoUtente($paulo->id, new NovoPacienteData(
                $paulo->nome, $paulo->telefone, $paulo->email, '0029314LA032', '1986-03-14', 'M', null,
            ));
        }
    }
}
