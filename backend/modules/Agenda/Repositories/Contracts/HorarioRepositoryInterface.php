<?php

namespace Modules\Agenda\Repositories\Contracts;

use Illuminate\Support\Collection;
use Modules\Agenda\Models\Horario;
use Modules\Shared\Repositories\Contracts\RepositoryInterface;

/**
 * @extends RepositoryInterface<Horario>
 */
interface HorarioRepositoryInterface extends RepositoryInterface
{
    /** @return Collection<int, Horario> da instituição do contexto */
    public function listar(?string $medicoId): Collection;

    /** @return Collection<int, Horario> horários activos do médico, sem depender do contexto (cálculo de vagas) */
    public function activosDoMedico(string $medicoId): Collection;

    /** Outro horário do mesmo médico, no mesmo dia, que se sobrepõe (em qualquer unidade). */
    public function sobrepoe(string $medicoId, int $diaSemana, string $inicio, string $fim, ?string $exceptoId): bool;
}
