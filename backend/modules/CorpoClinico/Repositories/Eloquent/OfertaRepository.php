<?php

namespace Modules\CorpoClinico\Repositories\Eloquent;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\CorpoClinico\Models\EspecialidadeInstituicao;
use Modules\CorpoClinico\Repositories\Contracts\OfertaRepositoryInterface;
use Modules\Shared\Repositories\Eloquent\BaseRepository;

/**
 * @extends BaseRepository<EspecialidadeInstituicao>
 */
class OfertaRepository extends BaseRepository implements OfertaRepositoryInterface
{
    protected function model(): string
    {
        return EspecialidadeInstituicao::class;
    }

    public function listar(): Collection
    {
        return $this->query()
            ->with('especialidade')
            ->addSelect([
                'medicos_activos' => DB::table('medico_especialidade')
                    ->join('medicos', 'medicos.id', '=', 'medico_especialidade.medico_id')
                    ->whereColumn('medico_especialidade.especialidade_id', 'instituicao_especialidades.especialidade_id')
                    ->whereColumn('medicos.instituicao_id', 'instituicao_especialidades.instituicao_id')
                    ->where('medicos.activo', true)
                    ->selectRaw('count(*)'),
            ])
            ->get()
            ->sortBy(fn (EspecialidadeInstituicao $o) => $o->especialidade->nome)
            ->values();
    }

    public function existe(string $instituicaoId, string $especialidadeId): bool
    {
        return $this->query()->withoutGlobalScopes()
            ->where('instituicao_id', $instituicaoId)
            ->where('especialidade_id', $especialidadeId)
            ->exists();
    }

    public function findSemContexto(string $instituicaoId, string $especialidadeId): ?EspecialidadeInstituicao
    {
        return $this->query()->withoutGlobalScopes()
            ->with('especialidade')
            ->where('instituicao_id', $instituicaoId)
            ->where('especialidade_id', $especialidadeId)
            ->first();
    }

    public function filtrarActivas(string $instituicaoId, array $especialidadeIds): array
    {
        return $this->query()->withoutGlobalScopes()
            ->where('instituicao_id', $instituicaoId)
            ->where('activa', true)
            ->whereIn('especialidade_id', $especialidadeIds)
            ->pluck('especialidade_id')
            ->all();
    }

    public function activasDasInstituicoes(array $instituicaoIds): Collection
    {
        return $this->query()->withoutGlobalScopes()
            ->whereIn('instituicao_id', $instituicaoIds)
            ->where('activa', true)
            ->get(['instituicao_id', 'especialidade_id', 'preco', 'duracao_consulta_min']);
    }
}
