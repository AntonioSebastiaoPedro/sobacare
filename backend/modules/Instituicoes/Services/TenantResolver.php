<?php

namespace Modules\Instituicoes\Services;

use Modules\Instituicoes\Enums\EstadoInstituicao;
use Modules\Instituicoes\Models\Membro;
use Modules\Instituicoes\Repositories\Contracts\MembroRepositoryInterface;
use Modules\Instituicoes\Repositories\Contracts\UnidadeRepositoryInterface;
use Modules\Shared\Exceptions\DomainException;
use Modules\Shared\Tenancy\TenantContext;

/**
 * Decide a instituição (e a unidade) do pedido no portal da instituição e preenche o TenantContext.
 * O frontend envia X-Instituicao quando o utilizador pertence a várias, e X-Unidade para filtrar por unidade.
 */
class TenantResolver
{
    public function __construct(
        private readonly MembroRepositoryInterface $membros,
        private readonly UnidadeRepositoryInterface $unidades,
        private readonly TenantContext $tenant,
    ) {}

    public function resolver(string $userId, ?string $instituicaoId, ?string $unidadeId): void
    {
        $pertencas = $this->membros->pertencasActivas($userId);

        $membro = $instituicaoId
            ? $pertencas->first(fn (Membro $m) => $m->instituicao_id === $instituicaoId)
            : ($pertencas->count() === 1 ? $pertencas->first() : null);

        if ($membro === null) {
            throw $pertencas->isEmpty()
                ? new DomainException('Não pertence a nenhuma instituição.', 403, 'SEM_INSTITUICAO')
                : new DomainException('Escolha a instituição.', 409, 'ESCOLHER_INSTITUICAO');
        }

        match ($membro->instituicao->estado) {
            EstadoInstituicao::Activa => null,
            EstadoInstituicao::Pendente => throw new DomainException('A adesão da instituição aguarda aprovação da SobaCare.', 403, 'INSTITUICAO_PENDENTE'),
            EstadoInstituicao::Suspensa => throw new DomainException('A instituição está suspensa. Contacte o suporte SobaCare.', 403, 'INSTITUICAO_SUSPENSA'),
            EstadoInstituicao::Rejeitada => throw new DomainException('O pedido de adesão da instituição foi recusado.', 403, 'INSTITUICAO_REJEITADA'),
        };

        // Um membro fixo numa unidade só trabalha nessa unidade.
        $unidade = $membro->unidade_id ?? $unidadeId;
        if ($unidade !== null) {
            $encontrada = $this->unidades->findSemContexto($unidade);
            if ($encontrada === null || $encontrada->instituicao_id !== $membro->instituicao_id) {
                throw new DomainException('Unidade inválida.', 422, 'UNIDADE_INVALIDA');
            }
        }

        $this->tenant->set($membro->instituicao_id, $unidade, $membro->papel->value, $userId);
    }
}
