<?php

namespace Modules\Instituicoes\Repositories\Eloquent;

use Illuminate\Support\Collection;
use Modules\Instituicoes\Models\Unidade;
use Modules\Instituicoes\Repositories\Contracts\UnidadeRepositoryInterface;
use Modules\Shared\Repositories\Eloquent\BaseRepository;

/**
 * @extends BaseRepository<Unidade>
 */
class UnidadeRepository extends BaseRepository implements UnidadeRepositoryInterface
{
    protected function model(): string
    {
        return Unidade::class;
    }

    public function listar(): Collection
    {
        return $this->query()->orderByDesc('principal')->orderBy('nome')->get();
    }

    public function findSemContexto(string $id): ?Unidade
    {
        return $this->query()->withoutGlobalScopes()->find($id);
    }

    public function findManySemContexto(array $ids): Collection
    {
        return $this->query()->withoutGlobalScopes()->whereIn('id', $ids)->get();
    }

    public function activasDe(string $instituicaoId): Collection
    {
        return $this->query()->withoutGlobalScopes()
            ->where('instituicao_id', $instituicaoId)
            ->where('activa', true)
            ->orderByDesc('principal')
            ->orderBy('nome')
            ->get();
    }

    public function desmarcarPrincipais(string $instituicaoId, string $excepto): void
    {
        $this->query()->withoutGlobalScopes()
            ->where('instituicao_id', $instituicaoId)
            ->whereKeyNot($excepto)
            ->update(['principal' => false]);
    }

    public function contarActivas(string $instituicaoId): int
    {
        return $this->query()->withoutGlobalScopes()
            ->where('instituicao_id', $instituicaoId)
            ->where('activa', true)
            ->count();
    }
}
