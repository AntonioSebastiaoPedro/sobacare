<?php

namespace Modules\CorpoClinico\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Modules\CorpoClinico\DTOs\FiltroMedicosData;
use Modules\CorpoClinico\DTOs\MedicoData;
use Modules\CorpoClinico\Models\Medico;
use Modules\CorpoClinico\Repositories\Contracts\MedicoRepositoryInterface;
use Modules\CorpoClinico\Repositories\Contracts\OfertaRepositoryInterface;
use Modules\Instituicoes\Contracts\InstituicaoDirectory;
use Modules\Shared\Exceptions\DomainException;
use Modules\Shared\Tenancy\TenantContext;

/** Corpo clínico da instituição do contexto. */
class MedicoService
{
    public function __construct(
        private readonly MedicoRepositoryInterface $medicos,
        private readonly OfertaRepositoryInterface $ofertas,
        private readonly InstituicaoDirectory $instituicoes,
        private readonly TenantContext $tenant,
    ) {}

    /** @return LengthAwarePaginator<int, Medico> */
    public function listar(FiltroMedicosData $filtro): LengthAwarePaginator
    {
        return $this->medicos->paginate($filtro);
    }

    public function mostrar(string $id): Medico
    {
        /** @var Medico $medico */
        $medico = $this->medicos->findOrFail($id);

        return $medico->load('especialidades');
    }

    public function criar(MedicoData $dados): Medico
    {
        $this->validar($dados, null);

        return DB::transaction(function () use ($dados) {
            /** @var Medico $medico */
            $medico = $this->medicos->create($this->atributos($dados));
            $this->medicos->sincronizarEspecialidades($medico, $dados->especialidadeIds);

            return $medico->load('especialidades');
        });
    }

    public function actualizar(string $id, MedicoData $dados): Medico
    {
        $medico = $this->mostrar($id);
        $this->validar($dados, $medico->id);

        return DB::transaction(function () use ($medico, $dados) {
            /** @var Medico $medico */
            $medico = $this->medicos->update($medico, $this->atributos($dados));
            $this->medicos->sincronizarEspecialidades($medico, $dados->especialidadeIds);

            return $medico->load('especialidades');
        });
    }

    /** Dá ao médico acesso ao portal da instituição (papel "medico"): vê a sua agenda e as suas consultas. */
    public function darAcesso(string $id, string $email): Medico
    {
        $medico = $this->mostrar($id);
        $userId = $this->instituicoes->garantirMembro($medico->instituicao_id, $medico->nome, $email, $medico->telefone, 'medico');

        /** @var Medico $medico */
        $medico = $this->medicos->update($medico, ['user_id' => $userId, 'email' => $medico->email ?? $email]);

        return $medico->load('especialidades');
    }

    private function validar(MedicoData $dados, ?string $medicoId): void
    {
        $instituicaoId = $this->tenant->requireInstituicaoId();

        if ($dados->unidadeId !== null && ! $this->instituicoes->unidadePertence($instituicaoId, $dados->unidadeId)) {
            throw new DomainException('A unidade escolhida não pertence à instituição.');
        }

        $activas = $this->ofertas->filtrarActivas($instituicaoId, $dados->especialidadeIds);
        if (count($activas) !== count(array_unique($dados->especialidadeIds))) {
            throw new DomainException('O médico só pode ter especialidades que a instituição oferece. Active-as primeiro em Especialidades.');
        }

        if ($dados->numeroOrdem !== null && $this->medicos->numeroOrdemEmUso($instituicaoId, $dados->numeroOrdem, $medicoId)) {
            throw new DomainException('Já existe um médico com este número de ordem.', 409);
        }
    }

    /** @return array<string, mixed> */
    private function atributos(MedicoData $dados): array
    {
        return [
            'nome' => $dados->nome,
            'numero_ordem' => $dados->numeroOrdem,
            'vinculo' => $dados->vinculo,
            'email' => $dados->email,
            'telefone' => $dados->telefone,
            'unidade_id' => $dados->unidadeId,
            'apresentacao' => $dados->apresentacao,
            'aceita_teleconsulta' => $dados->aceitaTeleconsulta,
            'activo' => $dados->activo,
        ];
    }
}
