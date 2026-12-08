<?php

namespace Modules\Marcacoes\Services;

use Carbon\CarbonImmutable;
use Modules\Marcacoes\Contracts\DTOs\EstatisticasMarcacoes;
use Modules\Marcacoes\Contracts\DTOs\MarcacaoSummary;
use Modules\Marcacoes\Contracts\MarcacaoDirectory;
use Modules\Marcacoes\Repositories\Contracts\MarcacaoRepositoryInterface;

class MarcacaoDirectoryService implements MarcacaoDirectory
{
    public function __construct(
        private readonly MarcacaoRepositoryInterface $marcacoes,
        private readonly MarcacaoApresentador $apresentador,
    ) {}

    public function find(string $marcacaoId): ?MarcacaoSummary
    {
        $marcacao = $this->marcacoes->findSemContexto($marcacaoId);

        return $marcacao ? $this->apresentador->um($marcacao) : null;
    }

    public function activasDoMedicoEntre(string $medicoId, CarbonImmutable $de, CarbonImmutable $ate): array
    {
        return $this->apresentador->varios($this->marcacoes->futurasActivasDoMedico($medicoId, $de, $ate));
    }

    public function activasDaInstituicaoEntre(string $instituicaoId, CarbonImmutable $de, CarbonImmutable $ate): array
    {
        return $this->apresentador->varios($this->marcacoes->futurasActivasDaInstituicao($instituicaoId, $de, $ate));
    }

    public function dosPacientes(array $pacienteIds): array
    {
        return $this->apresentador->varios($this->marcacoes->dosPacientes($pacienteIds));
    }

    public function estatisticas(CarbonImmutable $de, CarbonImmutable $ate, ?string $instituicaoId = null, bool $porDataDaMarcacao = false): EstatisticasMarcacoes
    {
        $agregados = $this->marcacoes->agregados($de->startOfDay(), $ate->endOfDay(), $instituicaoId, $porDataDaMarcacao ? 'created_at' : 'inicio');
        $total = array_sum($agregados['por_estado']);

        return new EstatisticasMarcacoes(
            total: $total,
            porEstado: $agregados['por_estado'],
            porCanal: $agregados['por_canal'],
            porModalidade: $agregados['por_modalidade'],
            porDia: $agregados['por_dia'],
            porEspecialidade: $agregados['por_especialidade'],
            porMedico: $agregados['por_medico'],
            porInstituicao: $agregados['por_instituicao'],
            taxaCancelamento: $total > 0 ? round(($agregados['por_estado']['cancelada'] ?? 0) / $total * 100, 1) : 0.0,
            horasMediasAteConfirmacao: $agregados['horas_ate_confirmacao'],
        );
    }

    public function paraExportacao(CarbonImmutable $de, CarbonImmutable $ate, ?string $instituicaoId = null): array
    {
        return $this->apresentador->varios($this->marcacoes->doPeriodo($de->startOfDay(), $ate->endOfDay(), $instituicaoId, 10000));
    }
}
