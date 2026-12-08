<?php

namespace Modules\Agenda\Repositories\Contracts;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Modules\Agenda\Models\ExcepcaoCalendario;
use Modules\Shared\Repositories\Contracts\RepositoryInterface;

/**
 * @extends RepositoryInterface<ExcepcaoCalendario>
 */
interface ExcepcaoCalendarioRepositoryInterface extends RepositoryInterface
{
    /** @return Collection<int, ExcepcaoCalendario> da instituição entre as datas (sem depender do contexto) */
    public function daInstituicaoEntre(string $instituicaoId, CarbonImmutable $de, CarbonImmutable $ate): Collection;

    /** Excepção da instituição do contexto para o dia. */
    public function doDia(CarbonImmutable $dia): ?ExcepcaoCalendario;
}
