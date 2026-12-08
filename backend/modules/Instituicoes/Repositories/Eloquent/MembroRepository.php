<?php

namespace Modules\Instituicoes\Repositories\Eloquent;

use Illuminate\Support\Collection;
use Modules\Instituicoes\Enums\PapelMembro;
use Modules\Instituicoes\Models\Membro;
use Modules\Instituicoes\Repositories\Contracts\MembroRepositoryInterface;
use Modules\Shared\Repositories\Eloquent\BaseRepository;

/**
 * @extends BaseRepository<Membro>
 */
class MembroRepository extends BaseRepository implements MembroRepositoryInterface
{
    protected function model(): string
    {
        return Membro::class;
    }

    public function pertencasActivas(string $userId): Collection
    {
        return $this->query()->withoutGlobalScopes()
            ->where('user_id', $userId)
            ->where('activo', true)
            ->with(['instituicao', 'unidade' => fn ($q) => $q->withoutGlobalScopes()])
            ->get()
            ->sortBy(fn (Membro $m) => $m->instituicao->nome)
            ->values();
    }

    public function listar(): Collection
    {
        return $this->query()->with('unidade:id,nome')->orderByDesc('activo')->latest()->get();
    }

    public function doUtilizadorNaInstituicao(string $instituicaoId, string $userId): ?Membro
    {
        return $this->query()->withoutGlobalScopes()->where('instituicao_id', $instituicaoId)->where('user_id', $userId)->first();
    }

    public function existe(string $instituicaoId, string $userId): bool
    {
        return $this->query()->withoutGlobalScopes()
            ->where('instituicao_id', $instituicaoId)
            ->where('user_id', $userId)
            ->exists();
    }

    public function contarActivosComPapel(string $instituicaoId, PapelMembro $papel): int
    {
        return $this->query()->withoutGlobalScopes()
            ->where('instituicao_id', $instituicaoId)
            ->where('papel', $papel)
            ->where('activo', true)
            ->count();
    }

    public function userIdsActivosComPapel(string $instituicaoId, PapelMembro $papel): array
    {
        /** @var list<string> */
        return $this->query()->withoutGlobalScopes()
            ->where('instituicao_id', $instituicaoId)
            ->where('papel', $papel)
            ->where('activo', true)
            ->pluck('user_id')
            ->values()
            ->all();
    }
}
