<?php

namespace Modules\Relatorios\Http\Requests\Concerns;

use Carbon\CarbonImmutable;
use Modules\Relatorios\DTOs\PeriodoRelatorio;

/** de/ate (AAAA-MM-DD), no máximo um ano; por omissão os últimos 30 dias. */
trait PedePeriodo
{
    /** @return array<string, mixed> */
    protected function regrasPeriodo(): array
    {
        return [
            'de' => ['nullable', 'date_format:Y-m-d'],
            'ate' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:de'],
        ];
    }

    public function periodo(): PeriodoRelatorio
    {
        $ate = $this->filled('ate') ? CarbonImmutable::parse($this->string('ate')->toString()) : CarbonImmutable::today();
        $de = $this->filled('de') ? CarbonImmutable::parse($this->string('de')->toString()) : $ate->subDays(29);

        return new PeriodoRelatorio($de->max($ate->subYear()), $ate);
    }
}
