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

    public function instituicoesDe(string $pacienteId): array
    {
        /** @var list<string> */
        return DB::table('paciente_instituicao')->where('paciente_id', $pacienteId)->pluck('instituicao_id')->all();
    }

    public function possiveisDuplicados(string $instituicaoId, int $limite): array
    {
        $daInstituicao = fn (string $alias) => "exists (select 1 from paciente_instituicao pi where pi.paciente_id = {$alias}.id and pi.instituicao_id = ?)";
        $semConta = fn (string $alias) => "{$alias}.user_id is null and {$alias}.titular_id is null and {$alias}.deleted_at is null";

        $linhas = DB::select("
            select a.id as a, b.id as b,
                case when lower(trim(a.nome)) = lower(trim(b.nome)) and a.data_nascimento = b.data_nascimento
                     then 'nome_nascimento' else 'telefone' end as motivo
            from pacientes a
            join pacientes b on a.id < b.id
            where {$semConta('a')} and {$semConta('b')}
              and {$daInstituicao('a')} and {$daInstituicao('b')}
              and (a.bi is null or b.bi is null or a.bi = b.bi)
              and (
                (lower(trim(a.nome)) = lower(trim(b.nome)) and a.data_nascimento is not null and a.data_nascimento = b.data_nascimento)
                or (a.telefone is not null and a.telefone = b.telefone)
              )
            order by a.nome
            limit ?
        ", [$instituicaoId, $instituicaoId, $limite]);

        return array_map(fn ($l) => ['a' => (string) $l->a, 'b' => (string) $l->b, 'motivo' => (string) $l->motivo], $linhas);
    }

    public function findMany(array $ids): Collection
    {
        return $this->query()->withTrashed()->with('titular')->whereIn('id', $ids)->get();
    }
}
