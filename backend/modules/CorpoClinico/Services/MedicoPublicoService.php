<?php

namespace Modules\CorpoClinico\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\LengthAwarePaginator as Paginator;
use Illuminate\Support\Collection;
use Modules\CorpoClinico\DTOs\FiltroMedicosData;
use Modules\CorpoClinico\DTOs\MedicoComContexto;
use Modules\CorpoClinico\Models\Medico;
use Modules\CorpoClinico\Repositories\Contracts\MedicoRepositoryInterface;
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
        );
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

        $itens = $medicos->map(fn (Medico $m) => new MedicoComContexto(
            $m,
            $instituicoes[$m->instituicao_id] ?? null,
            $m->unidade_id ? ($unidades[$m->unidade_id] ?? null) : null,
        ));

        return new Paginator($itens, $pagina->total(), $pagina->perPage(), $pagina->currentPage(), [
            'path' => Paginator::resolveCurrentPath(),
            'query' => Paginator::resolveQueryString(),
        ]);
    }
}
