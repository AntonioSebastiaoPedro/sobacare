<?php

namespace Modules\Identidade\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Modules\Identidade\DTOs\FiltroUtilizadoresData;
use Modules\Identidade\Events\EstadoContaAlterado;
use Modules\Identidade\Models\User;
use Modules\Identidade\Repositories\Contracts\UserRepositoryInterface;
use Modules\Shared\Exceptions\DomainException;

class UtilizadorAdminService
{
    public function __construct(private readonly UserRepositoryInterface $users) {}

    /** @return LengthAwarePaginator<int, User> */
    public function listar(FiltroUtilizadoresData $filtro): LengthAwarePaginator
    {
        return $this->users->paginate($filtro);
    }

    public function alterarEstado(User $alvo, bool $activo, User $admin): User
    {
        if ($alvo->is($admin)) {
            throw new DomainException('Não pode desactivar a sua própria conta.');
        }

        /** @var User $alvo */
        $alvo = $this->users->update($alvo, ['activo' => $activo]);
        EstadoContaAlterado::dispatch($alvo->id, $activo, $admin->id);

        return $alvo;
    }
}
