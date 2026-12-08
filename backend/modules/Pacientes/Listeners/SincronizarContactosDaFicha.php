<?php

namespace Modules\Pacientes\Listeners;

use Modules\Identidade\Events\PerfilActualizado;
use Modules\Pacientes\Services\FamiliaService;

class SincronizarContactosDaFicha
{
    public function __construct(private readonly FamiliaService $familia) {}

    public function handle(PerfilActualizado $evento): void
    {
        $this->familia->sincronizarContactos($evento->userId, $evento->nome, $evento->email, $evento->telefone);
    }
}
