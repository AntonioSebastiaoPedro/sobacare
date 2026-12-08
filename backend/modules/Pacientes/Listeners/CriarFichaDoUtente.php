<?php

namespace Modules\Pacientes\Listeners;

use Modules\Identidade\Events\UtenteRegistado;
use Modules\Pacientes\DTOs\NovoPacienteData;
use Modules\Pacientes\Services\PacienteService;

/** Um utente acabou de criar conta: cria a ficha (processo SOBA-xxxxxx) com os dados do registo. */
class CriarFichaDoUtente
{
    public function __construct(private readonly PacienteService $pacientes) {}

    public function handle(UtenteRegistado $evento): void
    {
        $this->pacientes->criarFichaDoUtente($evento->userId, new NovoPacienteData(
            nome: $evento->nome,
            telefone: $evento->telefone,
            email: $evento->email,
            bi: $evento->bi,
            dataNascimento: $evento->dataNascimento,
            sexo: $evento->sexo,
            convenio: null,
        ));
    }
}
