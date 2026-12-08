<?php

namespace Modules\Instituicoes\Services;

use Illuminate\Support\Collection;
use Modules\Instituicoes\DTOs\DepartamentoData;
use Modules\Instituicoes\Models\Departamento;
use Modules\Instituicoes\Repositories\Contracts\DepartamentoRepositoryInterface;

class DepartamentoService
{
    public function __construct(private readonly DepartamentoRepositoryInterface $departamentos) {}

    /** @return Collection<int, Departamento> */
    public function listar(?string $unidadeId): Collection
    {
        return $this->departamentos->listar($unidadeId);
    }

    public function criar(DepartamentoData $dados): Departamento
    {
        /** @var Departamento $departamento */
        $departamento = $this->departamentos->create($this->atributos($dados));

        return $departamento->load('unidade:id,nome');
    }

    public function actualizar(string $id, DepartamentoData $dados): Departamento
    {
        /** @var Departamento $departamento */
        $departamento = $this->departamentos->update($this->departamentos->findOrFail($id), $this->atributos($dados));

        return $departamento->load('unidade:id,nome');
    }

    public function remover(string $id): void
    {
        $this->departamentos->delete($this->departamentos->findOrFail($id));
    }

    /** @return array<string, mixed> */
    private function atributos(DepartamentoData $dados): array
    {
        return [
            'nome' => $dados->nome,
            'unidade_id' => $dados->unidadeId,
            'categoria' => $dados->categoria,
            'responsavel' => $dados->responsavel,
            'descricao' => $dados->descricao,
            'activo' => $dados->activo,
        ];
    }
}
