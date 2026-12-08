<?php

namespace Modules\Agenda\Services;

use Illuminate\Support\Collection;
use Modules\Agenda\DTOs\BloqueioData;
use Modules\Agenda\Events\AusenciaRegistada;
use Modules\Agenda\Models\Bloqueio;
use Modules\Agenda\Repositories\Contracts\BloqueioRepositoryInterface;

/** Ausências dos médicos (férias, formação…): retiram as vagas do intervalo. */
class BloqueioService
{
    public function __construct(
        private readonly BloqueioRepositoryInterface $bloqueios,
        private readonly MedicoDaInstituicao $medicos,
    ) {}

    /** @return Collection<int, Bloqueio> */
    public function listar(?string $medicoId): Collection
    {
        return $this->bloqueios->listar($medicoId);
    }

    public function criar(BloqueioData $dados): Bloqueio
    {
        $medico = $this->medicos->obter($dados->medicoId);

        /** @var Bloqueio $bloqueio */
        $bloqueio = $this->bloqueios->create([
            'medico_id' => $medico->id,
            'inicio' => $dados->inicio,
            'fim' => $dados->fim,
            'motivo' => $dados->motivo,
        ]);

        AusenciaRegistada::dispatch(
            $bloqueio->id, $bloqueio->instituicao_id, $bloqueio->medico_id,
            $bloqueio->inicio->toIso8601String(), $bloqueio->fim->toIso8601String(),
        );

        return $bloqueio;
    }

    public function remover(string $id): void
    {
        $this->bloqueios->delete($this->bloqueios->findOrFail($id));
    }
}
