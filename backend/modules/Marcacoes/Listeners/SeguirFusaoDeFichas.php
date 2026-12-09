<?php

namespace Modules\Marcacoes\Listeners;

use Modules\Marcacoes\Repositories\Contracts\ListaEsperaRepositoryInterface;
use Modules\Marcacoes\Repositories\Contracts\MarcacaoRepositoryInterface;
use Modules\Pacientes\Events\FichasFundidas;

/**
 * Fusão de fichas: as consultas e a lista de espera do duplicado passam para a ficha que ficou.
 * Síncrono de propósito: faz parte da transacção da fusão (tudo ou nada).
 */
class SeguirFusaoDeFichas
{
    public function __construct(
        private readonly MarcacaoRepositoryInterface $marcacoes,
        private readonly ListaEsperaRepositoryInterface $lista,
    ) {}

    public function handle(FichasFundidas $evento): void
    {
        $this->marcacoes->transferirDePaciente($evento->origemId, $evento->destinoId);
        $this->lista->transferirDePaciente($evento->origemId, $evento->destinoId);
    }
}
