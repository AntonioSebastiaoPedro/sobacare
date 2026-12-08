<?php

namespace Modules\Agenda\Http\Requests\Concerns;

use Carbon\CarbonImmutable;
use Modules\Agenda\DTOs\PeriodoData;
use Modules\Agenda\Services\NativeAgendaProvider;

/** de/ate (datas) e modalidade, para os pedidos de vagas. Por omissão: hoje e os 14 dias seguintes. */
trait PedeUmPeriodo
{
    /** @return array<string, mixed> */
    protected function regrasPeriodo(): array
    {
        return [
            'de' => ['nullable', 'date_format:Y-m-d'],
            'ate' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:de', 'before_or_equal:'.now()->addDays(NativeAgendaProvider::MAX_DIAS + 31)->toDateString()],
            'modalidade' => ['nullable', 'in:presencial,teleconsulta'],
        ];
    }

    public function periodo(): PeriodoData
    {
        $de = $this->filled('de') ? CarbonImmutable::parse($this->string('de')->toString()) : CarbonImmutable::today();
        $de = $de->max(CarbonImmutable::today());
        $ate = $this->filled('ate') ? CarbonImmutable::parse($this->string('ate')->toString()) : $de->addDays(14);

        return new PeriodoData($de, $ate, $this->nullableString('modalidade'));
    }
}
