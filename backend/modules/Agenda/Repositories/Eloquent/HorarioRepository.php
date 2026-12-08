<?php

namespace Modules\Agenda\Repositories\Eloquent;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\Agenda\Models\Horario;
use Modules\Agenda\Repositories\Contracts\HorarioRepositoryInterface;
use Modules\Shared\Repositories\Eloquent\BaseRepository;

/**
 * @extends BaseRepository<Horario>
 */
class HorarioRepository extends BaseRepository implements HorarioRepositoryInterface
{
    protected function model(): string
    {
        return Horario::class;
    }

    public function listar(?string $medicoId): Collection
    {
        return $this->query()
            ->when($medicoId, fn (Builder $q, string $id) => $q->where('medico_id', $id))
            ->orderBy('dia_semana')
            ->orderBy('hora_inicio')
            ->get();
    }

    public function activosDoMedico(string $medicoId): Collection
    {
        return $this->query()->withoutGlobalScopes()
            ->where('medico_id', $medicoId)
            ->where('activo', true)
            ->orderBy('dia_semana')
            ->orderBy('hora_inicio')
            ->get();
    }

    public function sobrepoe(string $medicoId, int $diaSemana, string $inicio, string $fim, ?string $exceptoId): bool
    {
        return $this->query()->withoutGlobalScopes()
            ->where('medico_id', $medicoId)
            ->where('dia_semana', $diaSemana)
            ->where('activo', true)
            ->where('hora_inicio', '<', $fim)
            ->where('hora_fim', '>', $inicio)
            ->when($exceptoId, fn (Builder $q, string $id) => $q->whereKeyNot($id))
            ->exists();
    }
}
