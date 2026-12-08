<?php

namespace Modules\Pacientes\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Identidade\Contracts\UserDirectory;
use Modules\Pacientes\DTOs\DependenteData;
use Modules\Pacientes\DTOs\NovoPacienteData;
use Modules\Pacientes\Repositories\Contracts\PacienteRepositoryInterface;
use Modules\Pacientes\Services\FamiliaService;
use Modules\Pacientes\Services\PacienteService;

/** Utente de demonstração (maquetas): Paulo Gaspar e o núcleo familiar. */
class PacientesSeeder extends Seeder
{
    public function __construct(
        private readonly UserDirectory $users,
        private readonly PacienteService $pacientes,
        private readonly FamiliaService $familia,
        private readonly PacienteRepositoryInterface $repositorio,
    ) {}

    public function run(): void
    {
        $paulo = $this->users->findByEmail('paulo.gaspar@sobacare.ao');
        if ($paulo === null) {
            return;
        }

        $this->pacientes->criarFichaDoUtente($paulo->id, new NovoPacienteData(
            $paulo->nome, $paulo->telefone, $paulo->email, '0029314LA032', '1986-03-14', 'M', 'ENSA',
        ));

        $existentes = $this->repositorio->daConta($paulo->id)->pluck('nome')->all();
        $dependentes = [
            new DependenteData('Helena Gaspar', 'Cônjuge', '0029315LA032', '1988-07-21', 'F', 'ENSA'),
            new DependenteData('Moisés Gaspar', 'Filho', '0098174LA088', '2015-02-10', 'M', null),
            new DependenteData('Sofia Gaspar', 'Filha', '0043124LA056', '2020-09-05', 'F', null),
        ];
        foreach ($dependentes as $dependente) {
            if (! in_array($dependente->nome, $existentes, true)) {
                $this->familia->adicionarDependente($paulo->id, $dependente);
            }
        }
    }
}
