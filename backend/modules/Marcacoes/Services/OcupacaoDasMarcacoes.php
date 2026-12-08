<?php

namespace Modules\Marcacoes\Services;

use Carbon\CarbonImmutable;
use Modules\Agenda\Contracts\DTOs\Intervalo;
use Modules\Agenda\Contracts\OcupacaoProvider;
use Modules\Marcacoes\Models\Marcacao;
use Modules\Marcacoes\Repositories\Contracts\MarcacaoRepositoryInterface;

/** Diz à Agenda que horários já estão ocupados por consultas activas (pendentes ou confirmadas). */
class OcupacaoDasMarcacoes implements OcupacaoProvider
{
    public function __construct(private readonly MarcacaoRepositoryInterface $marcacoes) {}

    public function ocupados(string $medicoId, CarbonImmutable $de, CarbonImmutable $ate): array
    {
        return $this->marcacoes->activasDoMedico($medicoId, $de, $ate)
            ->map(fn (Marcacao $m) => new Intervalo(CarbonImmutable::parse($m->inicio), CarbonImmutable::parse($m->fim)))
            ->values()
            ->all();
    }
}
