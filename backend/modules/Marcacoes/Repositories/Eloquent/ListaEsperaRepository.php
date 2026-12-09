<?php

namespace Modules\Marcacoes\Repositories\Eloquent;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Modules\Marcacoes\Models\EntradaListaEspera;
use Modules\Marcacoes\Repositories\Contracts\ListaEsperaRepositoryInterface;
use Modules\Shared\Repositories\Eloquent\BaseRepository;

/**
 * @extends BaseRepository<EntradaListaEspera>
 */
class ListaEsperaRepository extends BaseRepository implements ListaEsperaRepositoryInterface
{
    protected function model(): string
    {
        return EntradaListaEspera::class;
    }

    public function dosPacientes(array $pacienteIds): Collection
    {
        return $this->query()
            ->whereIn('paciente_id', $pacienteIds)
            ->whereDate('ate', '>=', today())
            ->orderBy('created_at')
            ->get();
    }

    public function doPacienteComMedico(string $pacienteId, string $medicoId): ?EntradaListaEspera
    {
        return $this->query()->where('paciente_id', $pacienteId)->where('medico_id', $medicoId)->first();
    }

    public function paraVaga(string $medicoId, CarbonImmutable $dia): Collection
    {
        return $this->query()
            ->where('medico_id', $medicoId)
            ->whereDate('de', '<=', $dia->toDateString())
            ->whereDate('ate', '>=', $dia->toDateString())
            ->orderBy('created_at')
            ->get();
    }

    public function transferirDePaciente(string $origemId, string $destinoId): void
    {
        $medicosDoDestino = $this->query()->where('paciente_id', $destinoId)->pluck('medico_id');
        $this->query()->where('paciente_id', $origemId)->whereIn('medico_id', $medicosDoDestino)->delete();
        $this->query()->where('paciente_id', $origemId)->update(['paciente_id' => $destinoId]);
    }

    public function contarDaConta(string $userId): int
    {
        return $this->query()->where('user_id', $userId)->whereDate('ate', '>=', today())->count();
    }
}
