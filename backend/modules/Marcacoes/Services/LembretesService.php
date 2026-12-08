<?php

namespace Modules\Marcacoes\Services;

use Carbon\CarbonImmutable;
use Modules\Marcacoes\Events\LembreteConsultaDevido;
use Modules\Marcacoes\Models\Marcacao;
use Modules\Marcacoes\Repositories\Contracts\MarcacaoRepositoryInterface;

/** Dispara os lembretes das consultas que começam dentro de N horas (uma só vez por consulta). */
class LembretesService
{
    public function __construct(
        private readonly MarcacaoRepositoryInterface $marcacoes,
        private readonly MarcacaoApresentador $apresentador,
    ) {}

    public function enviarDevidos(): int
    {
        $horas = (int) config('sobacare.notificacoes.lembrete_horas', 24);
        $devidas = $this->marcacoes->paraLembrete(CarbonImmutable::now()->addHours($horas));

        foreach ($devidas as $marcacao) {
            /** @var Marcacao $marcacao */
            $this->marcacoes->update($marcacao, ['lembrete_enviado_em' => now()]);
            LembreteConsultaDevido::dispatch($this->apresentador->um($marcacao));
        }

        return $devidas->count();
    }
}
