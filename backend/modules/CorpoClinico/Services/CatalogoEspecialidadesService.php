<?php

namespace Modules\CorpoClinico\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Modules\CorpoClinico\DTOs\EspecialidadeData;
use Modules\CorpoClinico\Models\Especialidade;
use Modules\CorpoClinico\Repositories\Contracts\EspecialidadeRepositoryInterface;

/** Catálogo global de especialidades (gerido pelo super-admin, lido por todos). */
class CatalogoEspecialidadesService
{
    public function __construct(private readonly EspecialidadeRepositoryInterface $especialidades) {}

    /** @return Collection<int, Especialidade> */
    public function listar(?string $pesquisa = null, bool $soActivas = true): Collection
    {
        return $this->especialidades->listar($pesquisa, $soActivas);
    }

    public function criar(EspecialidadeData $dados): Especialidade
    {
        /** @var Especialidade */
        return $this->especialidades->create($this->atributos($dados));
    }

    public function actualizar(string $id, EspecialidadeData $dados): Especialidade
    {
        /** @var Especialidade */
        return $this->especialidades->update($this->especialidades->findOrFail($id), $this->atributos($dados));
    }

    /** @return array<string, mixed> */
    private function atributos(EspecialidadeData $dados): array
    {
        return [
            'nome' => $dados->nome,
            'codigo' => Str::upper($dados->codigo),
            'descricao' => $dados->descricao,
            'activa' => $dados->activa,
        ];
    }
}
