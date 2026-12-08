<?php

namespace Modules\Instituicoes\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Identidade\Contracts\DTOs\NovoUtilizadorData;
use Modules\Identidade\Contracts\UserDirectory;
use Modules\Instituicoes\DTOs\MembroComUtilizador;
use Modules\Instituicoes\DTOs\MembroData;
use Modules\Instituicoes\DTOs\NovoMembroData;
use Modules\Instituicoes\Enums\PapelMembro;
use Modules\Instituicoes\Events\MembroAdicionado;
use Modules\Instituicoes\Models\Membro;
use Modules\Instituicoes\Repositories\Contracts\MembroRepositoryInterface;
use Modules\Shared\Exceptions\DomainException;
use Modules\Shared\Tenancy\TenantContext;

/** Equipa da instituição (administradores, recepção, médicos com conta). */
class EquipaService
{
    public function __construct(
        private readonly MembroRepositoryInterface $membros,
        private readonly UserDirectory $users,
        private readonly TenantContext $tenant,
    ) {}

    /** @return Collection<int, MembroComUtilizador> */
    public function listar(): Collection
    {
        $membros = $this->membros->listar();
        $users = $this->users->findMany($membros->pluck('user_id')->all());

        return $membros->map(fn (Membro $m) => new MembroComUtilizador($m, $users[$m->user_id] ?? null));
    }

    /**
     * Convida um membro: se já tem conta de staff, junta-a à instituição; senão cria a conta
     * e envia o e-mail para definir a palavra-passe.
     */
    public function adicionar(NovoMembroData $dados): MembroComUtilizador
    {
        $instituicaoId = $this->tenant->requireInstituicaoId();

        [$membro, $user, $contaNova] = DB::transaction(function () use ($dados, $instituicaoId) {
            $user = $this->users->findByEmail($dados->email);
            $contaNova = $user === null;

            if ($user && $user->papel !== 'staff') {
                throw new DomainException('Este e-mail pertence a uma conta de utente. Use um e-mail profissional.', 409, 'EMAIL_DE_UTENTE');
            }
            if ($user && $this->membros->existe($instituicaoId, $user->id)) {
                throw new DomainException('Esta pessoa já faz parte da equipa.', 409);
            }

            $user ??= $this->users->create(new NovoUtilizadorData($dados->nome, $dados->email, $dados->telefone, null, 'staff'));

            /** @var Membro $membro */
            $membro = $this->membros->create([
                'user_id' => $user->id,
                'papel' => $dados->papel,
                'unidade_id' => $dados->unidadeId,
            ]);

            return [$membro, $user, $contaNova];
        });

        if ($contaNova) {
            $this->users->sendPasswordSetupLink($user->id);
        }
        MembroAdicionado::dispatch($instituicaoId, $user->id, $dados->papel->value, $contaNova);

        return new MembroComUtilizador($membro->load('unidade:id,nome'), $user);
    }

    /**
     * Idempotente (usado por outros módulos, ex.: dar acesso a um médico): se já for membro, só reactiva e
     * acerta o papel; se tiver conta de staff, junta-a; senão cria a conta e envia o link da senha.
     */
    public function garantirMembro(string $instituicaoId, NovoMembroData $dados): string
    {
        $user = $this->users->findByEmail($dados->email);
        if ($user && $user->papel !== 'staff') {
            throw new DomainException('Este e-mail pertence a uma conta de utente. Use um e-mail profissional.', 409, 'EMAIL_DE_UTENTE');
        }

        $contaNova = $user === null;
        $user ??= $this->users->create(new NovoUtilizadorData($dados->nome, $dados->email, $dados->telefone, null, 'staff'));

        $existente = $this->membros->doUtilizadorNaInstituicao($instituicaoId, $user->id);
        if ($existente) {
            $this->membros->update($existente, ['papel' => $dados->papel, 'activo' => true]);
        } else {
            $this->membros->create(['instituicao_id' => $instituicaoId, 'user_id' => $user->id, 'papel' => $dados->papel]);
            MembroAdicionado::dispatch($instituicaoId, $user->id, $dados->papel->value, $contaNova);
        }

        if ($contaNova) {
            $this->users->sendPasswordSetupLink($user->id);
        }

        return $user->id;
    }

    public function actualizar(string $id, MembroData $dados, string $actorId): MembroComUtilizador
    {
        /** @var Membro $membro */
        $membro = $this->membros->findOrFail($id);

        $deixaDeSerAdmin = $membro->papel === PapelMembro::Admin && $membro->activo
            && ($dados->papel !== PapelMembro::Admin || ! $dados->activo);
        if ($deixaDeSerAdmin) {
            $this->garantirOutroAdmin($membro, $actorId);
        }

        /** @var Membro $membro */
        $membro = $this->membros->update($membro, [
            'papel' => $dados->papel,
            'unidade_id' => $dados->unidadeId,
            'activo' => $dados->activo,
        ]);

        return new MembroComUtilizador($membro->load('unidade:id,nome'), $this->users->find($membro->user_id));
    }

    private function garantirOutroAdmin(Membro $membro, string $actorId): void
    {
        if ($membro->user_id === $actorId) {
            throw new DomainException('Não pode retirar a si próprio o papel de administrador.');
        }
        if ($this->membros->contarActivosComPapel($membro->instituicao_id, PapelMembro::Admin) <= 1) {
            throw new DomainException('A instituição tem de ter pelo menos um administrador activo.');
        }
    }
}
