<?php

namespace Modules\Identidade\Repositories\Eloquent;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\Identidade\DTOs\FiltroUtilizadoresData;
use Modules\Identidade\Enums\Papel;
use Modules\Identidade\Models\User;
use Modules\Identidade\Repositories\Contracts\UserRepositoryInterface;
use Modules\Shared\Repositories\Eloquent\BaseRepository;

/**
 * @extends BaseRepository<User>
 */
class UserRepository extends BaseRepository implements UserRepositoryInterface
{
    protected function model(): string
    {
        return User::class;
    }

    public function findByEmail(string $email): ?User
    {
        return $this->query()->where('email', mb_strtolower($email))->first();
    }

    public function activosComPapel(Papel $papel): Collection
    {
        return $this->query()->where('papel', $papel)->where('activo', true)->get();
    }

    public function findMany(array $ids): Collection
    {
        return $this->query()->whereIn('id', $ids)->get();
    }

    public function paginate(FiltroUtilizadoresData $filtro): LengthAwarePaginator
    {
        return $this->query()
            ->when($filtro->pesquisa, function (Builder $query, string $pesquisa) {
                $termo = '%'.mb_strtolower($pesquisa).'%';
                $query->where(fn (Builder $q) => $q
                    ->whereRaw('lower(nome) like ?', [$termo])
                    ->orWhereRaw('lower(email) like ?', [$termo])
                    ->orWhere('telefone', 'like', $termo));
            })
            ->when($filtro->papel, fn (Builder $query, string $papel) => $query->where('papel', $papel))
            ->when($filtro->activo !== null, fn (Builder $query) => $query->where('activo', $filtro->activo))
            ->latest()
            ->paginate($this->perPage($filtro->perPage));
    }

    public function estatisticas(): array
    {
        $linha = $this->query()
            ->selectRaw("count(*) filter (where papel = 'utente') as utentes")
            ->selectRaw("count(*) filter (where papel = 'utente' and created_at >= ?) as utentes_novos_30d", [now()->subDays(30)])
            ->selectRaw("count(*) filter (where papel = 'staff') as equipa")
            ->toBase()
            ->first();

        return [
            'utentes' => (int) ($linha->utentes ?? 0),
            'utentes_novos_30d' => (int) ($linha->utentes_novos_30d ?? 0),
            'equipa' => (int) ($linha->equipa ?? 0),
        ];
    }

    public function registarAcesso(User $user): void
    {
        $user->forceFill(['ultimo_acesso_em' => now()])->saveQuietly();
    }
}
