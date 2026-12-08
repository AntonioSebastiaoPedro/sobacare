<?php

namespace Modules\Pacientes\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Pacientes\DTOs\ContactosPacienteData;
use Modules\Pacientes\DTOs\NovoPacienteData;
use Modules\Pacientes\Models\Paciente;
use Modules\Pacientes\Repositories\Contracts\PacienteRepositoryInterface;
use Modules\Shared\Exceptions\DomainException;
use Modules\Shared\Tenancy\TenantContext;

class PacienteService
{
    public function __construct(
        private readonly PacienteRepositoryInterface $pacientes,
        private readonly TenantContext $tenant,
    ) {}

    /** Ficha do utente criada no registo (evento UtenteRegistado). Idempotente. */
    public function criarFichaDoUtente(string $userId, NovoPacienteData $dados): Paciente
    {
        if ($existente = $this->pacientes->titularDoUtilizador($userId)) {
            return $existente;
        }

        // Se a recepção já o tinha registado (mesmo B.I.), a ficha passa a ser da conta.
        if ($dados->bi && ($porBi = $this->pacientes->findByBi($dados->bi)) && $porBi->user_id === null) {
            /** @var Paciente */
            return $this->pacientes->update($porBi, ['user_id' => $userId, 'telefone' => $dados->telefone, 'email' => $dados->email]);
        }

        return $this->criar([...$this->atributos($dados), 'user_id' => $userId]);
    }

    /** @return Collection<int, Paciente> o utente e os dependentes (por quem pode marcar) */
    public function daConta(string $userId): Collection
    {
        return $this->pacientes->daConta($userId);
    }

    /** @return LengthAwarePaginator<int, Paciente> */
    public function daInstituicao(?string $pesquisa, ?int $perPage): LengthAwarePaginator
    {
        return $this->pacientes->daInstituicao($this->tenant->requireInstituicaoId(), $pesquisa, $perPage);
    }

    /** @return array{total: int, novos_24h: int, com_convenio: int, cobertura_convenios: float} */
    public function estatisticas(): array
    {
        $e = $this->pacientes->estatisticasDaInstituicao($this->tenant->requireInstituicaoId());

        return [...$e, 'cobertura_convenios' => $e['total'] > 0 ? round($e['com_convenio'] / $e['total'] * 100, 1) : 0.0];
    }

    /** Ficha de um paciente conhecido pela instituição (com o titular, quando é dependente). */
    public function fichaNaInstituicao(string $id): Paciente
    {
        $paciente = $this->pacientes->find($id);
        if ($paciente === null || ! $this->pacientes->vinculado($paciente->id, $this->tenant->requireInstituicaoId())) {
            throw new DomainException('Paciente não encontrado no registo da instituição.', 404);
        }

        return $paciente->load('titular');
    }

    /**
     * A recepção só corrige fichas sem conta (registadas ao balcão). As fichas de utentes com conta
     * são mantidas pelo próprio utente no portal.
     */
    public function corrigirNaRecepcao(string $id, ContactosPacienteData $dados): Paciente
    {
        $paciente = $this->fichaNaInstituicao($id);
        if ($paciente->user_id !== null || $paciente->titular_id !== null) {
            throw new DomainException('Esta ficha é gerida pelo próprio utente no portal SobaCare.', 403, 'FICHA_DO_UTENTE');
        }
        if ($dados->bi && $dados->bi !== $paciente->bi && $this->pacientes->biEmUso($dados->bi, $paciente->id)) {
            throw new DomainException('Já existe uma ficha com este número de B.I.', 409, 'BI_EM_USO');
        }

        /** @var Paciente */
        return $this->pacientes->update($paciente, [
            'nome' => $dados->nome,
            'telefone' => $dados->telefone,
            'email' => $dados->email,
            'bi' => $dados->bi,
            'data_nascimento' => $dados->dataNascimento,
            'sexo' => $dados->sexo,
            'convenio' => $dados->convenio,
        ]);
    }

    /**
     * Registo na recepção (marcação por telefone ou ao balcão). Se o B.I. já existir na rede, reaproveita
     * a ficha (evita duplicados) e passa a ser conhecida pela instituição.
     */
    public function registarNaRecepcao(NovoPacienteData $dados): Paciente
    {
        $instituicaoId = $this->tenant->requireInstituicaoId();

        return DB::transaction(function () use ($dados, $instituicaoId) {
            $paciente = ($dados->bi ? $this->pacientes->findByBi($dados->bi) : null)
                ?? $this->criar([...$this->atributos($dados), 'registado_por_instituicao_id' => $instituicaoId]);
            $this->pacientes->vincular($paciente->id, $instituicaoId);

            return $paciente;
        });
    }

    /** @param array<string, mixed> $atributos */
    private function criar(array $atributos): Paciente
    {
        /** @var Paciente */
        return $this->pacientes->create([...$atributos, 'processo' => $this->pacientes->proximoProcesso()]);
    }

    /** @return array<string, mixed> */
    private function atributos(NovoPacienteData $dados): array
    {
        return [
            'nome' => $dados->nome,
            'telefone' => $dados->telefone,
            'email' => $dados->email,
            'bi' => $dados->bi,
            'data_nascimento' => $dados->dataNascimento,
            'sexo' => $dados->sexo,
            'convenio' => $dados->convenio,
        ];
    }
}
