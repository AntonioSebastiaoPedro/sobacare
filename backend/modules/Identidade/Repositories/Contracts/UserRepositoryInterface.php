<?php

namespace Modules\Identidade\Repositories\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Modules\Identidade\DTOs\FiltroUtilizadoresData;
use Modules\Identidade\Models\User;
use Modules\Shared\Repositories\Contracts\RepositoryInterface;

/**
 * @extends RepositoryInterface<User>
 */
interface UserRepositoryInterface extends RepositoryInterface
{
    public function findByEmail(string $email): ?User;

    /**
     * @param  list<string>  $ids
     * @return Collection<int, User>
     */
    public function findMany(array $ids): Collection;

    /** @return LengthAwarePaginator<int, User> */
    public function paginate(FiltroUtilizadoresData $filtro): LengthAwarePaginator;

    public function registarAcesso(User $user): void;
}
