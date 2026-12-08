<?php

namespace Modules\CorpoClinico\Contracts;

use Modules\CorpoClinico\Contracts\DTOs\MedicoSummary;
use Modules\CorpoClinico\Contracts\DTOs\OfertaEspecialidadeSummary;

/** API pública do módulo CorpoClinico. */
interface MedicoDirectory
{
    public function find(string $medicoId): ?MedicoSummary;

    /**
     * @param  list<string>  $ids
     * @return array<string, MedicoSummary> indexado pelo id
     */
    public function findMany(array $ids): array;

    /** Médico da instituição associado a esta conta (papel "medico" no portal da instituição). */
    public function doUtilizador(string $instituicaoId, string $userId): ?MedicoSummary;

    /** @return list<MedicoSummary> médicos activos de uma instituição */
    public function daInstituicao(string $instituicaoId): array;

    /** @return array{medicos_activos: int, especialidades_no_catalogo: int} */
    public function estatisticasGlobais(): array;

    public function oferta(string $instituicaoId, string $especialidadeId): ?OfertaEspecialidadeSummary;

    /**
     * Nomes das especialidades do catálogo.
     *
     * @param  list<string>  $ids
     * @return array<string, string> id => nome
     */
    public function nomesEspecialidades(array $ids): array;
}
