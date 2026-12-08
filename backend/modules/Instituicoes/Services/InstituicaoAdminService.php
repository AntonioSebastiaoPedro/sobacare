<?php

namespace Modules\Instituicoes\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Modules\Identidade\Contracts\UserDirectory;
use Modules\Instituicoes\DTOs\AlterarEstadoData;
use Modules\Instituicoes\DTOs\FiltroInstituicoesData;
use Modules\Instituicoes\DTOs\InstituicaoData;
use Modules\Instituicoes\DTOs\ResponsavelData;
use Modules\Instituicoes\Enums\EstadoInstituicao;
use Modules\Instituicoes\Enums\ModoConectividade;
use Modules\Instituicoes\Enums\Plano;
use Modules\Instituicoes\Events\InstituicaoEstadoAlterado;
use Modules\Instituicoes\Models\Instituicao;
use Modules\Instituicoes\Repositories\Contracts\InstituicaoRepositoryInterface;
use Modules\Shared\Exceptions\DomainException;

/** Gestão das instituições pelo super-admin (Hospitais & Redes). */
class InstituicaoAdminService
{
    public function __construct(
        private readonly InstituicaoRepositoryInterface $instituicoes,
        private readonly InstituicaoFactoryService $factory,
        private readonly UserDirectory $users,
    ) {}

    /** @return LengthAwarePaginator<int, Instituicao> */
    public function listar(FiltroInstituicoesData $filtro): LengthAwarePaginator
    {
        return $this->instituicoes->paginate($filtro);
    }

    /** @return array<string, int> total por estado (separadores Todas / Pendentes / Activas / Suspensas) */
    public function contagens(): array
    {
        $porEstado = $this->instituicoes->contagemPorEstado();
        $contagens = ['todas' => array_sum($porEstado)];
        foreach (EstadoInstituicao::cases() as $estado) {
            $contagens[$estado->value] = $porEstado[$estado->value] ?? 0;
        }

        return $contagens;
    }

    public function mostrar(string $id): Instituicao
    {
        /** @var Instituicao */
        return $this->instituicoes->findOrFail($id);
    }

    /** Registo directo (já activa). O responsável recebe um e-mail para definir a palavra-passe. */
    public function registar(InstituicaoData $dados, ResponsavelData $responsavel, string $adminId): Instituicao
    {
        [$instituicao, $responsavelId] = DB::transaction(
            fn () => $this->factory->criar($dados, $responsavel, EstadoInstituicao::Activa, $adminId),
        );

        $this->users->sendPasswordSetupLink($responsavelId);

        return $instituicao;
    }

    public function alterarEstado(string $id, AlterarEstadoData $dados, string $adminId): Instituicao
    {
        $instituicao = $this->mostrar($id);
        $de = $instituicao->estado;

        if (! $de->podePassarPara($dados->estado)) {
            throw new DomainException("Não é possível passar de \"{$de->value}\" para \"{$dados->estado->value}\".");
        }

        $alteracoes = ['estado' => $dados->estado, 'motivo_estado' => $dados->motivo];
        if ($dados->estado === EstadoInstituicao::Activa && $instituicao->aprovada_em === null) {
            $alteracoes += ['aprovada_em' => now(), 'aprovada_por' => $adminId];
        }

        /** @var Instituicao $instituicao */
        $instituicao = $this->instituicoes->update($instituicao, $alteracoes);
        InstituicaoEstadoAlterado::dispatch($instituicao->id, $de->value, $dados->estado->value, $dados->motivo, $adminId);

        return $instituicao;
    }

    public function alterarPlano(string $id, Plano $plano, ModoConectividade $modo): Instituicao
    {
        if ($modo === ModoConectividade::Standalone && ! $plano->permiteStandalone()) {
            throw new DomainException('O Modo Standalone só está disponível nos planos START e ESSENTIAL.');
        }

        /** @var Instituicao */
        return $this->instituicoes->update($this->mostrar($id), ['plano' => $plano, 'modo_conectividade' => $modo]);
    }
}
