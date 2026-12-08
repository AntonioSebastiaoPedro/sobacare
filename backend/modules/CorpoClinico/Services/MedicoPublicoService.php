<?php

namespace Modules\CorpoClinico\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\LengthAwarePaginator as Paginator;
use Illuminate\Support\Collection;
use Modules\CorpoClinico\DTOs\FiltroMedicosData;
use Modules\CorpoClinico\DTOs\MedicoComContexto;
use Modules\CorpoClinico\Models\EspecialidadeInstituicao;
use Modules\CorpoClinico\Models\Medico;
use Modules\CorpoClinico\Repositories\Contracts\MedicoRepositoryInterface;
use Modules\CorpoClinico\Repositories\Contracts\OfertaRepositoryInterface;
use Modules\Instituicoes\Contracts\InstituicaoDirectory;
use Modules\Shared\Exceptions\DomainException;

/**
 * Médicos vistos de fora de uma instituição: pesquisa dos utentes (só activos de instituições activas)
 * e listagem global do super-admin. A instituição e a unidade vêm do módulo Instituicoes (contrato).
 */
class MedicoPublicoService
{
    public function __construct(
        private readonly MedicoRepositoryInterface $medicos,
        private readonly InstituicaoDirectory $instituicoes,
        private readonly OfertaRepositoryInterface $ofertas,
    ) {}

    /** @return LengthAwarePaginator<int, MedicoComContexto> */
    public function pesquisar(FiltroMedicosData $filtro, ?string $provincia): LengthAwarePaginator
    {
        $pagina = $this->medicos->paginateSemContexto(new FiltroMedicosData(
            pesquisa: $filtro->pesquisa,
            especialidadeId: $filtro->especialidadeId,
            activo: true,
            instituicaoIds: $this->instituicoes->idsActivas($provincia),
            instituicaoId: $filtro->instituicaoId,
            teleconsulta: $filtro->teleconsulta,
            perPage: $filtro->perPage,
        ));

        return $this->comContexto($pagina);
    }

    /** @return LengthAwarePaginator<int, MedicoComContexto> todos os médicos da rede (super-admin) */
    public function listarGlobal(FiltroMedicosData $filtro): LengthAwarePaginator
    {
        return $this->comContexto($this->medicos->paginateSemContexto($filtro));
    }

    public function mostrar(string $id): MedicoComContexto
    {
        $medico = $this->medicos->findSemContexto($id);
        if ($medico === null || ! $medico->activo || ! $this->instituicoes->isActiva($medico->instituicao_id)) {
            throw new DomainException('Médico não encontrado.', 404);
        }

        return new MedicoComContexto(
            $medico,
            $this->instituicoes->find($medico->instituicao_id),
            $medico->unidade_id ? $this->instituicoes->findUnidade($medico->unidade_id) : null,
            $this->ofertasPorInstituicao([$medico->instituicao_id])[$medico->instituicao_id] ?? [],
        );
    }

    /**
     * @param  list<string>  $instituicaoIds
     * @return array<string, array<string, array{preco: string|null, duracao_consulta_min: int}>> por instituição e especialidade
     */
    private function ofertasPorInstituicao(array $instituicaoIds): array
    {
        $mapa = [];
        foreach ($this->ofertas->activasDasInstituicoes($instituicaoIds) as $oferta) {
            /** @var EspecialidadeInstituicao $oferta */
            $mapa[$oferta->instituicao_id][$oferta->especialidade_id] = ['preco' => $oferta->preco, 'duracao_consulta_min' => $oferta->duracao_consulta_min];
        }

        return $mapa;
    }

    /**
     * @param  LengthAwarePaginator<int, Medico>  $pagina
     * @return LengthAwarePaginator<int, MedicoComContexto>
     */
    private function comContexto(LengthAwarePaginator $pagina): LengthAwarePaginator
    {
        /** @var Collection<int, Medico> $medicos */
        $medicos = collect($pagina->items());
        $instituicoes = $this->instituicoes->findMany($medicos->pluck('instituicao_id')->all());
        $unidades = $this->instituicoes->findUnidades($medicos->pluck('unidade_id')->filter()->values()->all());
        $ofertas = $this->ofertasPorInstituicao($medicos->pluck('instituicao_id')->unique()->values()->all());

        $itens = $medicos->map(fn (Medico $m) => new MedicoComContexto(
            $m,
            $instituicoes[$m->instituicao_id] ?? null,
            $m->unidade_id ? ($unidades[$m->unidade_id] ?? null) : null,
            $ofertas[$m->instituicao_id] ?? [],
        ));

        return new Paginator($itens, $pagina->total(), $pagina->perPage(), $pagina->currentPage(), [
            'path' => Paginator::resolveCurrentPath(),
            'query' => Paginator::resolveQueryString(),
        ]);
    }
}
