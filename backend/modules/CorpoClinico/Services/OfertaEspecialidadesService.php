<?php

namespace Modules\CorpoClinico\Services;

use Illuminate\Support\Collection;
use Modules\CorpoClinico\DTOs\OfertaData;
use Modules\CorpoClinico\Models\EspecialidadeInstituicao;
use Modules\CorpoClinico\Repositories\Contracts\EspecialidadeRepositoryInterface;
use Modules\CorpoClinico\Repositories\Contracts\OfertaRepositoryInterface;
use Modules\Shared\Exceptions\DomainException;
use Modules\Shared\Tenancy\TenantContext;

/** Especialidades que a instituição do contexto oferece. */
class OfertaEspecialidadesService
{
    public function __construct(
        private readonly OfertaRepositoryInterface $ofertas,
        private readonly EspecialidadeRepositoryInterface $catalogo,
        private readonly TenantContext $tenant,
    ) {}

    /** @return Collection<int, EspecialidadeInstituicao> */
    public function listar(): Collection
    {
        return $this->ofertas->listar();
    }

    public function activar(OfertaData $dados): EspecialidadeInstituicao
    {
        $especialidade = $this->catalogo->findOrFail($dados->especialidadeId);
        if (! $especialidade->activa) {
            throw new DomainException('Esta especialidade não está disponível no catálogo.');
        }
        if ($this->ofertas->existe($this->tenant->requireInstituicaoId(), $dados->especialidadeId)) {
            throw new DomainException('A instituição já oferece esta especialidade.', 409);
        }

        /** @var EspecialidadeInstituicao $oferta */
        $oferta = $this->ofertas->create($this->atributos($dados));

        return $oferta->load('especialidade');
    }

    public function actualizar(string $id, OfertaData $dados): EspecialidadeInstituicao
    {
        /** @var EspecialidadeInstituicao $oferta */
        $oferta = $this->ofertas->update($this->ofertas->findOrFail($id), [
            'gabinete' => $dados->gabinete,
            'duracao_consulta_min' => $dados->duracaoConsultaMin,
            'preco' => $dados->preco,
            'activa' => $dados->activa,
        ]);

        return $oferta->load('especialidade');
    }

    /** @return array<string, mixed> */
    private function atributos(OfertaData $dados): array
    {
        return [
            'especialidade_id' => $dados->especialidadeId,
            'gabinete' => $dados->gabinete,
            'duracao_consulta_min' => $dados->duracaoConsultaMin,
            'preco' => $dados->preco,
            'activa' => $dados->activa,
        ];
    }
}
