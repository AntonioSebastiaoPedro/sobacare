<?php

namespace Modules\Instituicoes\Broadcasting;

use Illuminate\Contracts\Auth\Authenticatable;
use Modules\Instituicoes\Enums\EstadoInstituicao;
use Modules\Instituicoes\Models\Membro;
use Modules\Instituicoes\Repositories\Contracts\MembroRepositoryInterface;

/** Canal privado instituicao.{id}: só membros activos de uma instituição activa (recepção, administração). */
class InstituicaoChannel
{
    public function __construct(private readonly MembroRepositoryInterface $membros) {}

    public function join(Authenticatable $user, string $instituicaoId): bool
    {
        return $this->membros->pertencasActivas((string) $user->getAuthIdentifier())
            ->contains(fn (Membro $m) => $m->instituicao_id === $instituicaoId && $m->instituicao->estado === EstadoInstituicao::Activa);
    }
}
