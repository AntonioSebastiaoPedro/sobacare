<?php

namespace Modules\Pacientes\Repositories\Eloquent;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Pacientes\Models\Paciente;
use Modules\Pacientes\Repositories\Contracts\PacienteRepositoryInterface;
use Modules\Shared\Repositories\Eloquent\BaseRepository;

/**
 * @extends BaseRepository<Paciente>
 */
class PacienteRepository extends BaseRepository implements PacienteRepositoryInterface
{
    protected function model(): string
    {
        return Paciente::class;
    }

    public function proximoProcesso(): string
    {
        $numero = (int) DB::selectOne("select nextval('pacientes_processo_seq') as n")->n;

        return 'SOBA-'.str_pad((string) $numero, 6, '0', STR_PAD_LEFT);
    }

    public function titularDoUtilizador(string $userId): ?Paciente
    {
        return $this->query()->where('user_id', $userId)->whereNull('titular_id')->first();
    }

    public function daConta(string $userId): Collection
    {
        $titular = $this->titularDoUtilizador($userId);
        if ($titular === null) {
            return new Collection;
        }

        return $this->query()
            ->where(fn (Builder $q) => $q->whereKey($titular->id)->orWhere('titular_id', $titular->id))
            ->orderByRaw('titular_id is not null')
            ->orderBy('nome')
            ->get();
    }

    public function findByBi(string $bi): ?Paciente
    {
        return $this->query()->where('bi', $bi)->first();
    }

    public function biEmUso(string $bi, ?string $exceptoId): bool
    {
        return $this->query()->withTrashed()->where('bi', $bi)->when($exceptoId, fn (Builder $q, string $id) => $q->whereKeyNot($id))->exists();
    }

    public function dependenteDaConta(string $userId, string $pacienteId): ?Paciente
    {
        $titular = $this->titularDoUtilizador($userId);

        return $titular ? $this->query()->where('titular_id', $titular->id)->find($pacienteId) : null;
    }

    public function todasDaConta(string $userId): Collection
    {
        $titular = $this->titularDoUtilizador($userId);
        if ($titular === null) {
            return new Collection;
        }

        return $this->query()->withTrashed()->where(fn (Builder $q) => $q->whereKey($titular->id)->orWhere('titular_id', $titular->id))->get();
    }

    public function daInstituicao(string $instituicaoId, ?string $pesquisa, ?int $perPage): LengthAwarePaginator
    {
        return $this->query()
            ->whereExists(fn ($q) => $q->selectRaw('1')->from('paciente_instituicao')
                ->whereColumn('paciente_instituicao.paciente_id', 'pacientes.id')
                ->where('paciente_instituicao.instituicao_id', $instituicaoId))
            ->when($pesquisa, function (Builder $q, string $termo) {
                $like = '%'.mb_strtolower($termo).'%';
                $q->where(fn (Builder $w) => $w
                    ->whereRaw('lower(nome) like ?', [$like])
                    ->orWhere('processo', 'like', '%'.mb_strtoupper($termo).'%')
                    ->orWhere('bi', 'like', '%'.mb_strtoupper($termo).'%')
                    ->orWhere('telefone', 'like', '%'.preg_replace('/\s+/', '', $termo).'%'));
            })
            ->orderBy('nome')
            ->paginate($this->perPage($perPage, 20));
    }

    public function estatisticasDaInstituicao(string $instituicaoId): array
    {
        $linha = DB::table('paciente_instituicao')
            ->join('pacientes', 'pacientes.id', '=', 'paciente_instituicao.paciente_id')
            ->where('paciente_instituicao.instituicao_id', $instituicaoId)
            ->whereNull('pacientes.deleted_at')
            ->selectRaw('count(*) as total')
            ->selectRaw('count(*) filter (where paciente_instituicao.created_at >= ?) as novos_24h', [now()->subDay()])
            ->selectRaw("count(*) filter (where coalesce(pacientes.convenio, '') <> '') as com_convenio")
            ->first();

        return [
            'total' => (int) ($linha->total ?? 0),
            'novos_24h' => (int) ($linha->novos_24h ?? 0),
            'com_convenio' => (int) ($linha->com_convenio ?? 0),
        ];
    }

    public function vinculado(string $pacienteId, string $instituicaoId): bool
    {
        return DB::table('paciente_instituicao')->where(['paciente_id' => $pacienteId, 'instituicao_id' => $instituicaoId])->exists();
    }

    public function vincular(string $pacienteId, string $instituicaoId): void
    {
        DB::table('paciente_instituicao')->insertOrIgnore(['paciente_id' => $pacienteId, 'instituicao_id' => $instituicaoId, 'created_at' => now()]);
    }

    public function findMany(array $ids): Collection
    {
        return $this->query()->withTrashed()->with('titular')->whereIn('id', $ids)->get();
    }
}
