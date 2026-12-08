<?php

namespace Modules\Instituicoes\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Instituicoes\DTOs\UnidadeData;
use Modules\Instituicoes\Models\Unidade;
use Modules\Instituicoes\Repositories\Contracts\UnidadeRepositoryInterface;
use Modules\Shared\Exceptions\DomainException;
use Modules\Shared\Tenancy\TenantContext;

class UnidadeService
{
    public function __construct(
        private readonly UnidadeRepositoryInterface $unidades,
        private readonly TenantContext $tenant,
    ) {}

    /** @return Collection<int, Unidade> */
    public function listar(): Collection
    {
        return $this->unidades->listar();
    }

    public function criar(UnidadeData $dados): Unidade
    {
        return DB::transaction(function () use ($dados) {
            /** @var Unidade $unidade */
            $unidade = $this->unidades->create($dados->toArray());
            $this->garantirPrincipalUnica($unidade);

            return $unidade;
        });
    }

    public function actualizar(string $id, UnidadeData $dados): Unidade
    {
        return DB::transaction(function () use ($id, $dados) {
            /** @var Unidade $unidade */
            $unidade = $this->unidades->findOrFail($id);

            if ($unidade->principal && ! $dados->principal) {
                throw new DomainException('Defina outra unidade como principal antes de retirar esta.');
            }
            if ($unidade->activa && ! $dados->activa) {
                $this->garantirQueSobraOutraActiva($unidade);
            }

            /** @var Unidade $unidade */
            $unidade = $this->unidades->update($unidade, $dados->toArray());
            $this->garantirPrincipalUnica($unidade);

            return $unidade;
        });
    }

    public function remover(string $id): void
    {
        /** @var Unidade $unidade */
        $unidade = $this->unidades->findOrFail($id);

        if ($unidade->principal) {
            throw new DomainException('A unidade principal não pode ser removida.');
        }
        $this->garantirQueSobraOutraActiva($unidade);

        $this->unidades->delete($unidade);
    }

    private function garantirPrincipalUnica(Unidade $unidade): void
    {
        if ($unidade->principal) {
            $this->unidades->desmarcarPrincipais($this->tenant->requireInstituicaoId(), $unidade->id);
        }
    }

    private function garantirQueSobraOutraActiva(Unidade $unidade): void
    {
        if ($unidade->activa && $this->unidades->contarActivas($unidade->instituicao_id) <= 1) {
            throw new DomainException('A instituição tem de ter pelo menos uma unidade activa.');
        }
    }
}
