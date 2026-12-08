<?php

namespace Modules\Agenda\Repositories\Eloquent;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Modules\Agenda\Models\ExcepcaoCalendario;
use Modules\Agenda\Repositories\Contracts\ExcepcaoCalendarioRepositoryInterface;
use Modules\Shared\Repositories\Eloquent\BaseRepository;

/**
 * @extends BaseRepository<ExcepcaoCalendario>
 */
class ExcepcaoCalendarioRepository extends BaseRepository implements ExcepcaoCalendarioRepositoryInterface
{
    protected function model(): string
    {
        return ExcepcaoCalendario::class;
    }

    public function daInstituicaoEntre(string $instituicaoId, CarbonImmutable $de, CarbonImmutable $ate): Collection
    {
        return $this->query()->withoutGlobalScopes()
            ->where('instituicao_id', $instituicaoId)
            ->whereBetween('data', [$de->toDateString(), $ate->toDateString()])
            ->orderBy('data')
            ->get();
    }

    public function doDia(CarbonImmutable $dia): ?ExcepcaoCalendario
    {
        return $this->query()->whereDate('data', $dia->toDateString())->first();
    }
}
