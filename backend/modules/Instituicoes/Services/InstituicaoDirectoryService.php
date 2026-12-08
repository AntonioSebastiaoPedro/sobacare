<?php

namespace Modules\Instituicoes\Services;

use Modules\Instituicoes\Contracts\DTOs\InstituicaoSummary;
use Modules\Instituicoes\Contracts\DTOs\UnidadeSummary;
use Modules\Instituicoes\Contracts\InstituicaoDirectory;
use Modules\Instituicoes\DTOs\NovoMembroData;
use Modules\Instituicoes\Enums\PapelMembro;
use Modules\Instituicoes\Models\Instituicao;
use Modules\Instituicoes\Models\Unidade;
use Modules\Instituicoes\Repositories\Contracts\InstituicaoRepositoryInterface;
use Modules\Instituicoes\Repositories\Contracts\MembroRepositoryInterface;
use Modules\Instituicoes\Repositories\Contracts\UnidadeRepositoryInterface;

/** Implementação local do contrato público InstituicaoDirectory. */
class InstituicaoDirectoryService implements InstituicaoDirectory
{
    public function __construct(
        private readonly InstituicaoRepositoryInterface $instituicoes,
        private readonly UnidadeRepositoryInterface $unidades,
        private readonly EquipaService $equipa,
        private readonly MembroRepositoryInterface $membros,
    ) {}

    public function garantirMembro(string $instituicaoId, string $nome, string $email, ?string $telefone, string $papel): string
    {
        return $this->equipa->garantirMembro($instituicaoId, new NovoMembroData($nome, $email, $telefone, PapelMembro::from($papel), null));
    }

    public function find(string $id): ?InstituicaoSummary
    {
        $instituicao = $this->instituicoes->find($id);

        return $instituicao ? $this->summary($instituicao) : null;
    }

    public function findMany(array $ids): array
    {
        return $this->instituicoes->findMany(array_values(array_unique($ids)))
            ->mapWithKeys(fn (Instituicao $i) => [$i->id => $this->summary($i)])
            ->all();
    }

    public function estatisticasGlobais(): array
    {
        return [
            'por_estado' => $this->instituicoes->contagemPorEstado(),
            'activas_por_plano' => $this->instituicoes->contagemActivasPor('plano'),
            'activas_por_modo' => $this->instituicoes->contagemActivasPor('modo_conectividade'),
            'novas_30d' => $this->instituicoes->criadasDesde(now()->subDays(30)->toImmutable()),
        ];
    }

    public function todas(): array
    {
        return $this->instituicoes->todas()->map(fn (Instituicao $i) => $this->summary($i))->values()->all();
    }

    public function findBySlug(string $slug): ?InstituicaoSummary
    {
        $instituicao = $this->instituicoes->findBySlug($slug);

        return $instituicao ? $this->summary($instituicao) : null;
    }

    public function unidadesDe(string $instituicaoId): array
    {
        return $this->unidades->activasDe($instituicaoId)
            ->map(fn (Unidade $u) => $this->unidadeSummary($u))
            ->values()
            ->all();
    }

    public function isActiva(string $id): bool
    {
        return (bool) $this->instituicoes->find($id)?->isActiva();
    }

    public function idsActivas(?string $provincia = null): array
    {
        return $this->instituicoes->idsActivas($provincia);
    }

    public function findUnidade(string $unidadeId): ?UnidadeSummary
    {
        $unidade = $this->unidades->findSemContexto($unidadeId);

        return $unidade ? $this->unidadeSummary($unidade) : null;
    }

    public function findUnidades(array $ids): array
    {
        return $this->unidades->findManySemContexto(array_values(array_unique($ids)))
            ->mapWithKeys(fn (Unidade $u) => [$u->id => $this->unidadeSummary($u)])
            ->all();
    }

    public function administradoresDe(string $instituicaoId): array
    {
        return $this->membros->userIdsActivosComPapel($instituicaoId, PapelMembro::Admin);
    }

    public function unidadePertence(string $instituicaoId, string $unidadeId): bool
    {
        $unidade = $this->unidades->findSemContexto($unidadeId);

        return $unidade !== null && $unidade->activa && $unidade->instituicao_id === $instituicaoId;
    }

    private function summary(Instituicao $i): InstituicaoSummary
    {
        return new InstituicaoSummary(
            id: $i->id,
            nome: $i->nome,
            slug: $i->slug,
            tipo: $i->tipo->value,
            provincia: $i->provincia,
            municipio: $i->municipio,
            plano: $i->plano->value,
            modoConectividade: $i->modo_conectividade->value,
            estado: $i->estado->value,
            confirmacaoAutomatica: (bool) $i->confirmacao_automatica,
            prazoConfirmacaoHoras: (int) $i->prazo_confirmacao_horas,
        );
    }

    private function unidadeSummary(Unidade $u): UnidadeSummary
    {
        return new UnidadeSummary(
            id: $u->id,
            instituicaoId: $u->instituicao_id,
            nome: $u->nome,
            provincia: $u->provincia,
            municipio: $u->municipio,
            endereco: $u->endereco,
            activa: $u->activa,
        );
    }
}
