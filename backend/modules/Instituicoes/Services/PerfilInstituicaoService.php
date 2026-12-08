<?php

namespace Modules\Instituicoes\Services;

use Modules\Instituicoes\DTOs\PerfilInstituicaoData;
use Modules\Instituicoes\DTOs\RegrasMarcacaoData;
use Modules\Instituicoes\Models\Instituicao;
use Modules\Instituicoes\Repositories\Contracts\InstituicaoRepositoryInterface;
use Modules\Shared\Tenancy\TenantContext;

/** Perfil institucional gerido pela própria instituição (sem plano nem estado). */
class PerfilInstituicaoService
{
    public function __construct(
        private readonly InstituicaoRepositoryInterface $instituicoes,
        private readonly TenantContext $tenant,
    ) {}

    public function obter(): Instituicao
    {
        /** @var Instituicao */
        return $this->instituicoes->findOrFail($this->tenant->requireInstituicaoId());
    }

    public function actualizar(PerfilInstituicaoData $dados): Instituicao
    {
        /** @var Instituicao */
        return $this->instituicoes->update($this->obter(), $dados->toArray());
    }

    public function actualizarRegrasMarcacao(RegrasMarcacaoData $dados): Instituicao
    {
        /** @var Instituicao */
        return $this->instituicoes->update($this->obter(), [
            'confirmacao_automatica' => $dados->confirmacaoAutomatica,
            'prazo_confirmacao_horas' => $dados->prazoConfirmacaoHoras,
        ]);
    }
}
