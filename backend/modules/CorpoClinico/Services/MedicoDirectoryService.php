<?php

namespace Modules\CorpoClinico\Services;

use Modules\CorpoClinico\Contracts\DTOs\MedicoSummary;
use Modules\CorpoClinico\Contracts\DTOs\OfertaEspecialidadeSummary;
use Modules\CorpoClinico\Contracts\MedicoDirectory;
use Modules\CorpoClinico\Models\Especialidade;
use Modules\CorpoClinico\Models\Medico;
use Modules\CorpoClinico\Repositories\Contracts\EspecialidadeRepositoryInterface;
use Modules\CorpoClinico\Repositories\Contracts\MedicoRepositoryInterface;
use Modules\CorpoClinico\Repositories\Contracts\OfertaRepositoryInterface;

class MedicoDirectoryService implements MedicoDirectory
{
    public function __construct(
        private readonly MedicoRepositoryInterface $medicos,
        private readonly OfertaRepositoryInterface $ofertas,
        private readonly EspecialidadeRepositoryInterface $especialidades,
    ) {}

    public function find(string $medicoId): ?MedicoSummary
    {
        $medico = $this->medicos->findSemContexto($medicoId);

        return $medico ? $this->summary($medico) : null;
    }

    public function findMany(array $ids): array
    {
        return $this->medicos->findManySemContexto(array_values(array_unique($ids)))
            ->mapWithKeys(fn (Medico $m) => [$m->id => $this->summary($m)])
            ->all();
    }

    public function doUtilizador(string $instituicaoId, string $userId): ?MedicoSummary
    {
        $medico = $this->medicos->doUtilizador($instituicaoId, $userId);

        return $medico ? $this->summary($medico) : null;
    }

    public function daInstituicao(string $instituicaoId): array
    {
        return $this->medicos->activosDaInstituicao($instituicaoId)
            ->map(fn (Medico $m) => $this->summary($m))
            ->values()
            ->all();
    }

    public function estatisticasGlobais(): array
    {
        return [
            'medicos_activos' => $this->medicos->contarActivos(),
            'especialidades_no_catalogo' => $this->especialidades->listar(null, true)->count(),
        ];
    }

    public function oferta(string $instituicaoId, string $especialidadeId): ?OfertaEspecialidadeSummary
    {
        $oferta = $this->ofertas->findSemContexto($instituicaoId, $especialidadeId);
        if ($oferta === null) {
            return null;
        }

        return new OfertaEspecialidadeSummary(
            especialidadeId: $oferta->especialidade_id,
            instituicaoId: $oferta->instituicao_id,
            nome: $oferta->especialidade->nome,
            codigo: $oferta->especialidade->codigo,
            gabinete: $oferta->gabinete,
            duracaoConsultaMin: $oferta->duracao_consulta_min,
            preco: $oferta->preco,
            activa: $oferta->activa && $oferta->especialidade->activa,
        );
    }

    public function nomesEspecialidades(array $ids): array
    {
        return $this->especialidades->findMany(array_values(array_unique($ids)))
            ->mapWithKeys(fn (Especialidade $e) => [$e->id => $e->nome])
            ->all();
    }

    private function summary(Medico $m): MedicoSummary
    {
        return new MedicoSummary(
            id: $m->id,
            instituicaoId: $m->instituicao_id,
            unidadeId: $m->unidade_id,
            nome: $m->nome,
            numeroOrdem: $m->numero_ordem,
            aceitaTeleconsulta: $m->aceita_teleconsulta,
            activo: $m->activo,
            especialidades: $m->especialidades->map(fn (Especialidade $e) => ['id' => $e->id, 'nome' => $e->nome])->values()->all(),
        );
    }
}
