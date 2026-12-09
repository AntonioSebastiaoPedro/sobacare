<?php

namespace Modules\Marcacoes\Repositories\Contracts;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Modules\Marcacoes\Models\EntradaListaEspera;
use Modules\Shared\Repositories\Contracts\RepositoryInterface;

/**
 * @extends RepositoryInterface<EntradaListaEspera>
 */
interface ListaEsperaRepositoryInterface extends RepositoryInterface
{
    /**
     * @param  list<string>  $pacienteIds
     * @return Collection<int, EntradaListaEspera> ainda válidas, por ordem de inscrição
     */
    public function dosPacientes(array $pacienteIds): Collection;

    public function doPacienteComMedico(string $pacienteId, string $medicoId): ?EntradaListaEspera;

    /** @return Collection<int, EntradaListaEspera> à espera de uma vaga com o médico neste dia (por ordem de inscrição) */
    public function paraVaga(string $medicoId, CarbonImmutable $dia): Collection;

    public function contarDaConta(string $userId): int;

    /** Fusão de fichas: as inscrições passam para o destino; as que já existiriam com o mesmo médico são descartadas. */
    public function transferirDePaciente(string $origemId, string $destinoId): void;
}
