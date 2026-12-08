<?php

namespace Modules\Agenda\Services;

use Carbon\CarbonImmutable;
use Modules\Agenda\Contracts\AgendaProvider;
use Modules\Agenda\Contracts\DTOs\Intervalo;
use Modules\Agenda\Contracts\DTOs\Vaga;
use Modules\Agenda\Contracts\OcupacaoProvider;
use Modules\Agenda\Models\Bloqueio;
use Modules\Agenda\Models\Horario;
use Modules\Agenda\Repositories\Contracts\BloqueioRepositoryInterface;
use Modules\Agenda\Repositories\Contracts\HorarioRepositoryInterface;

/**
 * Agenda nativa (Modo Standalone): as vagas saem dos horários semanais do médico, menos os dias em que a
 * instituição está fechada (feriados e encerramentos), os bloqueios, as consultas já marcadas
 * (OcupacaoProvider) e o que já passou (com uma antecedência mínima).
 */
class NativeAgendaProvider implements AgendaProvider
{
    /** Período máximo pedido de uma vez (protege a API). */
    public const MAX_DIAS = 62;

    public function __construct(
        private readonly HorarioRepositoryInterface $horarios,
        private readonly BloqueioRepositoryInterface $bloqueios,
        private readonly OcupacaoProvider $ocupacoes,
        private readonly CalendarioService $calendario,
    ) {}

    public function vagas(string $medicoId, CarbonImmutable $de, CarbonImmutable $ate, ?string $modalidade = null): array
    {
        $de = $de->startOfDay();
        $ate = CarbonImmutable::parse(min($ate->endOfDay(), $de->addDays(self::MAX_DIAS)->endOfDay()));

        $horarios = $this->horarios->activosDoMedico($medicoId);
        if ($horarios->isEmpty()) {
            return [];
        }

        $indisponiveis = [
            ...$this->bloqueios->doMedicoEntre($medicoId, $de, $ate)->map(fn (Bloqueio $b) => new Intervalo(
                CarbonImmutable::parse($b->inicio), CarbonImmutable::parse($b->fim),
            ))->all(),
            ...$this->ocupacoes->ocupados($medicoId, $de, $ate),
        ];
        // Feriados nacionais (salvo se a instituição abrir) e dias em que a instituição fecha.
        $fechados = $this->calendario->diasFechados($horarios->firstOrFail()->instituicao_id, $de, $ate);
        $minimo = CarbonImmutable::now()->addMinutes((int) config('sobacare.agenda.antecedencia_min', 60));

        $vagas = [];
        for ($dia = $de; $dia <= $ate; $dia = $dia->addDay()) {
            if (isset($fechados[$dia->toDateString()])) {
                continue;
            }
            foreach ($horarios as $horario) {
                if (! $this->valeNoDia($horario, $dia) || ($modalidade && ! $horario->modalidade->permite($modalidade))) {
                    continue;
                }

                foreach ($this->slots($horario, $dia) as [$inicio, $fim]) {
                    if ($inicio < $minimo || $this->ocupado($indisponiveis, $inicio, $fim)) {
                        continue;
                    }
                    $vagas[] = new Vaga($medicoId, $inicio, $fim, $horario->unidade_id, $horario->modalidade->modalidades());
                }
            }
        }

        usort($vagas, fn (Vaga $a, Vaga $b) => $a->inicio <=> $b->inicio);

        return $vagas;
    }

    public function vagaEm(string $medicoId, CarbonImmutable $inicio, string $modalidade): ?Vaga
    {
        foreach ($this->vagas($medicoId, $inicio, $inicio, $modalidade) as $vaga) {
            if ($vaga->inicio->equalTo($inicio)) {
                return $vaga;
            }
        }

        return null;
    }

    private function valeNoDia(Horario $horario, CarbonImmutable $dia): bool
    {
        return $horario->dia_semana === $dia->dayOfWeekIso
            && ($horario->valido_de === null || $dia->greaterThanOrEqualTo($horario->valido_de->startOfDay()))
            && ($horario->valido_ate === null || $dia->lessThanOrEqualTo($horario->valido_ate->endOfDay()));
    }

    /** @return iterable<array{0: CarbonImmutable, 1: CarbonImmutable}> */
    private function slots(Horario $horario, CarbonImmutable $dia): iterable
    {
        $inicio = $dia->setTimeFromTimeString($horario->hora_inicio);
        $fimTurno = $dia->setTimeFromTimeString($horario->hora_fim);
        $duracao = max(5, $horario->duracao_slot_min);

        for ($slot = $inicio; $slot->addMinutes($duracao) <= $fimTurno; $slot = $slot->addMinutes($duracao)) {
            yield [$slot, $slot->addMinutes($duracao)];
        }
    }

    /** @param list<Intervalo> $indisponiveis */
    private function ocupado(array $indisponiveis, CarbonImmutable $inicio, CarbonImmutable $fim): bool
    {
        foreach ($indisponiveis as $intervalo) {
            if ($intervalo->sobrepoe($inicio, $fim)) {
                return true;
            }
        }

        return false;
    }
}
