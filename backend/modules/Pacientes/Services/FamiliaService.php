<?php

namespace Modules\Pacientes\Services;

use Modules\Pacientes\DTOs\DependenteData;
use Modules\Pacientes\DTOs\FichaData;
use Modules\Pacientes\Models\Paciente;
use Modules\Pacientes\Repositories\Contracts\PacienteRepositoryInterface;
use Modules\Shared\Exceptions\DomainException;

/** Núcleo familiar do utente: a sua ficha e os dependentes por quem marca consultas. */
class FamiliaService
{
    public const MAX_DEPENDENTES = 10;

    public function __construct(private readonly PacienteRepositoryInterface $pacientes) {}

    public function ficha(string $userId): Paciente
    {
        return $this->pacientes->titularDoUtilizador($userId)
            ?? throw new DomainException('A sua ficha de utente ainda não existe. Contacte o suporte.', 404);
    }

    public function actualizarFicha(string $userId, FichaData $dados): Paciente
    {
        $ficha = $this->ficha($userId);
        $this->garantirBiLivre($dados->bi, $ficha->id);

        /** @var Paciente */
        return $this->pacientes->update($ficha, [
            'bi' => $dados->bi,
            'data_nascimento' => $dados->dataNascimento,
            'sexo' => $dados->sexo,
            'convenio' => $dados->convenio,
        ]);
    }

    /** Sincroniza o nome e os contactos da ficha com a conta (evento do módulo Identidade). */
    public function sincronizarContactos(string $userId, string $nome, string $email, ?string $telefone): void
    {
        if ($ficha = $this->pacientes->titularDoUtilizador($userId)) {
            $this->pacientes->update($ficha, ['nome' => $nome, 'email' => $email, 'telefone' => $telefone]);
        }
    }

    public function adicionarDependente(string $userId, DependenteData $dados): Paciente
    {
        $titular = $this->ficha($userId);
        if ($this->pacientes->daConta($userId)->count() > self::MAX_DEPENDENTES) {
            throw new DomainException('Atingiu o número máximo de dependentes.');
        }
        $this->garantirBiLivre($dados->bi, null);

        /** @var Paciente */
        return $this->pacientes->create([
            ...$this->atributos($dados),
            'processo' => $this->pacientes->proximoProcesso(),
            'titular_id' => $titular->id,
        ]);
    }

    public function actualizarDependente(string $userId, string $id, DependenteData $dados): Paciente
    {
        $dependente = $this->dependente($userId, $id);
        $this->garantirBiLivre($dados->bi, $dependente->id);

        /** @var Paciente */
        return $this->pacientes->update($dependente, $this->atributos($dados));
    }

    /** Arquiva a ficha (as consultas passadas continuam no histórico). */
    public function removerDependente(string $userId, string $id): void
    {
        $this->pacientes->delete($this->dependente($userId, $id));
    }

    private function dependente(string $userId, string $id): Paciente
    {
        return $this->pacientes->dependenteDaConta($userId, $id) ?? throw new DomainException('Dependente não encontrado.', 404);
    }

    private function garantirBiLivre(?string $bi, ?string $exceptoId): void
    {
        if ($bi !== null && $this->pacientes->biEmUso($bi, $exceptoId)) {
            throw new DomainException('Já existe uma ficha com este número de B.I. Contacte o suporte se for um erro.', 409, 'BI_EM_USO');
        }
    }

    /** @return array<string, mixed> */
    private function atributos(DependenteData $dados): array
    {
        return [
            'nome' => $dados->nome,
            'parentesco' => $dados->parentesco,
            'bi' => $dados->bi,
            'data_nascimento' => $dados->dataNascimento,
            'sexo' => $dados->sexo,
            'convenio' => $dados->convenio,
        ];
    }
}
