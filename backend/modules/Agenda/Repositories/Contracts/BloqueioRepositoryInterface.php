<?php

namespace Modules\Agenda\Repositories\Contracts;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Modules\Agenda\Models\Bloqueio;
use Modules\Shared\Repositories\Contracts\RepositoryInterface;

/**
 * @extends RepositoryInterface<Bloqueio>
 */
interface BloqueioRepositoryInterface extends RepositoryInterface
{
    /** @return Collection<int, Bloqueio> da instituição do contexto, a partir de hoje */
    public function listar(?string $medicoId): Collection;

    /** @return Collection<int, Bloqueio> do médico que tocam o intervalo, sem depender do contexto */
    public function doMedicoEntre(string $medicoId, CarbonImmutable $de, CarbonImmutable $ate): Collection;
}
