<?php

namespace Modules\Agenda\Services;

use Carbon\CarbonImmutable;
use Modules\Agenda\DTOs\DiaCalendario;
use Modules\Agenda\DTOs\ExcepcaoCalendarioData;
use Modules\Agenda\Events\EncerramentoRegistado;
use Modules\Agenda\Models\ExcepcaoCalendario;
use Modules\Agenda\Repositories\Contracts\ExcepcaoCalendarioRepositoryInterface;
use Modules\Shared\Exceptions\DomainException;
use Modules\Shared\Tenancy\TenantContext;

/**
 * Calendário da instituição: os feriados nacionais fecham a agenda, salvo se a instituição abrir nesse dia;
 * a instituição pode ainda fechar dias úteis (feriado municipal, inventário…).
 */
class CalendarioService
{
    public function __construct(
        private readonly FeriadosNacionais $feriados,
        private readonly ExcepcaoCalendarioRepositoryInterface $excepcoes,
        private readonly TenantContext $tenant,
    ) {}

    /** @return list<DiaCalendario> feriados e excepções do ano (instituição do contexto) */
    public function doAno(int $ano): array
    {
        $de = CarbonImmutable::create($ano, 1, 1)->startOfDay();
        $ate = $de->endOfYear();

        return $this->dias($this->tenant->requireInstituicaoId(), $de, $ate);
    }

    /** @return array<string, string> Y-m-d => motivo, dos dias sem vagas na instituição (sem depender do contexto) */
    public function diasFechados(string $instituicaoId, CarbonImmutable $de, CarbonImmutable $ate): array
    {
        $fechados = [];
        foreach ($this->dias($instituicaoId, $de->startOfDay(), $ate->endOfDay()) as $dia) {
            if ($dia->fechado) {
                $fechados[$dia->data] = $dia->motivo ?? $dia->feriado ?? 'Encerrado';
            }
        }

        return $fechados;
    }

    public function marcar(ExcepcaoCalendarioData $dados): DiaCalendario
    {
        if ($dados->data->lessThan(CarbonImmutable::today())) {
            throw new DomainException('Não é possível alterar dias que já passaram.');
        }
        $feriado = $this->feriados->nome($dados->data);
        if ($dados->tipo === ExcepcaoCalendario::ABRE && $feriado === null) {
            throw new DomainException('Este dia não é feriado nacional: a instituição já está aberta.');
        }
        if ($dados->tipo === ExcepcaoCalendario::FECHA && $feriado !== null) {
            throw new DomainException('Este dia já é feriado nacional: a instituição já está fechada.');
        }

        $existente = $this->excepcoes->doDia($dados->data);
        $atributos = ['data' => $dados->data->toDateString(), 'tipo' => $dados->tipo, 'motivo' => $dados->motivo];
        $existente ? $this->excepcoes->update($existente, $atributos) : $this->excepcoes->create($atributos);

        if ($dados->tipo === ExcepcaoCalendario::FECHA) {
            EncerramentoRegistado::dispatch($this->tenant->requireInstituicaoId(), $dados->data->toDateString(), $dados->motivo);
        }

        return $this->dia($dados->data);
    }

    /** Volta ao calendário nacional nesse dia. */
    public function repor(CarbonImmutable $data): DiaCalendario
    {
        $existente = $this->excepcoes->doDia($data) ?? throw new DomainException('Este dia não tem alterações.', 404);
        if ($data->lessThan(CarbonImmutable::today())) {
            throw new DomainException('Não é possível alterar dias que já passaram.');
        }
        $this->excepcoes->delete($existente);

        // Deixar de abrir num feriado fecha o dia: as consultas já marcadas ficam afectadas.
        $feriado = $this->feriados->nome($data);
        if ($existente->tipo === ExcepcaoCalendario::ABRE && $feriado !== null) {
            EncerramentoRegistado::dispatch($this->tenant->requireInstituicaoId(), $data->toDateString(), $feriado);
        }

        return $this->dia($data);
    }

    private function dia(CarbonImmutable $data): DiaCalendario
    {
        return $this->dias($this->tenant->requireInstituicaoId(), $data->startOfDay(), $data->endOfDay())[0]
            ?? new DiaCalendario($data->toDateString(), null, null, null, false);
    }

    /** @return list<DiaCalendario> */
    private function dias(string $instituicaoId, CarbonImmutable $de, CarbonImmutable $ate): array
    {
        $feriados = $this->feriados->entre($de, $ate);
        $excepcoes = $this->excepcoes->daInstituicaoEntre($instituicaoId, $de, $ate)
            ->keyBy(fn (ExcepcaoCalendario $e) => $e->data->toDateString());

        $datas = array_unique([...array_keys($feriados), ...$excepcoes->keys()->all()]);
        sort($datas);

        return array_map(function (string $data) use ($feriados, $excepcoes) {
            /** @var ExcepcaoCalendario|null $excepcao */
            $excepcao = $excepcoes->get($data);
            $feriado = $feriados[$data] ?? null;

            return new DiaCalendario(
                data: $data,
                feriado: $feriado,
                excepcao: $excepcao?->tipo,
                motivo: $excepcao?->motivo,
                fechado: $excepcao ? $excepcao->tipo === ExcepcaoCalendario::FECHA : $feriado !== null,
            );
        }, $datas);
    }
}
