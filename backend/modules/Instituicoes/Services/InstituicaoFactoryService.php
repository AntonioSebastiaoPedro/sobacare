<?php

namespace Modules\Instituicoes\Services;

use Illuminate\Support\Str;
use Modules\Identidade\Contracts\DTOs\NovoUtilizadorData;
use Modules\Identidade\Contracts\UserDirectory;
use Modules\Instituicoes\DTOs\InstituicaoData;
use Modules\Instituicoes\DTOs\ResponsavelData;
use Modules\Instituicoes\Enums\EstadoInstituicao;
use Modules\Instituicoes\Enums\ModoConectividade;
use Modules\Instituicoes\Enums\PapelMembro;
use Modules\Instituicoes\Events\MembroAdicionado;
use Modules\Instituicoes\Models\Instituicao;
use Modules\Instituicoes\Repositories\Contracts\InstituicaoRepositoryInterface;
use Modules\Instituicoes\Repositories\Contracts\MembroRepositoryInterface;
use Modules\Instituicoes\Repositories\Contracts\UnidadeRepositoryInterface;
use Modules\Shared\Exceptions\DomainException;

/**
 * Cria uma instituição completa: a instituição, a unidade principal (sede) e o administrador.
 * Usado pela adesão pública e pelo registo directo do super-admin. Corre dentro da transacção de quem chama.
 */
class InstituicaoFactoryService
{
    public function __construct(
        private readonly InstituicaoRepositoryInterface $instituicoes,
        private readonly UnidadeRepositoryInterface $unidades,
        private readonly MembroRepositoryInterface $membros,
        private readonly UserDirectory $users,
    ) {}

    /** @return array{0: Instituicao, 1: string} a instituição e o id do administrador */
    public function criar(InstituicaoData $dados, ResponsavelData $responsavel, EstadoInstituicao $estado, ?string $aprovadaPor = null): array
    {
        if ($dados->modoConectividade === ModoConectividade::Standalone && ! $dados->plano->permiteStandalone()) {
            throw new DomainException('O Modo Standalone só está disponível nos planos START e ESSENTIAL.');
        }

        if ($this->users->findByEmail($responsavel->email)) {
            throw new DomainException('Já existe uma conta com o e-mail do responsável. Use outro e-mail ou contacte o suporte.', 409, 'EMAIL_EM_USO');
        }

        /** @var Instituicao $instituicao */
        $instituicao = $this->instituicoes->create([
            ...$dados->toAttributes(),
            'slug' => $this->slugUnico($dados->nome),
            'estado' => $estado,
            'aprovada_em' => $estado === EstadoInstituicao::Activa ? now() : null,
            'aprovada_por' => $aprovadaPor,
        ]);

        $this->unidades->create([
            'instituicao_id' => $instituicao->id,
            'nome' => 'Sede',
            'provincia' => $dados->provincia,
            'municipio' => $dados->municipio,
            'endereco' => $dados->endereco,
            'telefone' => $dados->telefone,
            'principal' => true,
        ]);

        $user = $this->users->create(new NovoUtilizadorData(
            nome: $responsavel->nome,
            email: $responsavel->email,
            telefone: $responsavel->telefone,
            password: $responsavel->password,
            papel: 'staff',
        ));

        $this->membros->create([
            'instituicao_id' => $instituicao->id,
            'user_id' => $user->id,
            'papel' => PapelMembro::Admin,
        ]);

        MembroAdicionado::dispatch($instituicao->id, $user->id, PapelMembro::Admin->value, true);

        return [$instituicao, $user->id];
    }

    private function slugUnico(string $nome): string
    {
        $base = Str::slug($nome) ?: 'instituicao';
        $slug = $base;
        for ($i = 2; $this->instituicoes->slugExists($slug); $i++) {
            $slug = "$base-$i";
        }

        return $slug;
    }
}
