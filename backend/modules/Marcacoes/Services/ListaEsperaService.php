<?php

namespace Modules\Marcacoes\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Modules\Agenda\Contracts\AgendaProvider;
use Modules\CorpoClinico\Contracts\MedicoDirectory;
use Modules\Instituicoes\Contracts\InstituicaoDirectory;
use Modules\Marcacoes\Contracts\DTOs\MarcacaoSummary;
use Modules\Marcacoes\DTOs\EntradaEsperaView;
use Modules\Marcacoes\DTOs\NovaEntradaEsperaData;
use Modules\Marcacoes\Enums\Modalidade;
use Modules\Marcacoes\Events\VagaLibertadaParaEspera;
use Modules\Marcacoes\Models\EntradaListaEspera;
use Modules\Marcacoes\Repositories\Contracts\ListaEsperaRepositoryInterface;
use Modules\Pacientes\Contracts\PacienteDirectory;
use Modules\Shared\Exceptions\DomainException;

/**
 * Lista de espera: o utente sem vaga que lhe sirva inscreve-se para um médico num intervalo de datas.
 * Quando uma consulta é cancelada e o horário fica livre, todos os inscritos para esse dia são avisados;
 * quem marcar primeiro fica com a vaga (sem reservas presas). Marcar com o médico tira a pessoa da lista.
 */
class ListaEsperaService
{
    /** Inscrições válidas por conta (protege contra abusos). */
    public const MAX_POR_CONTA = 10;

    /** Duração máxima de uma inscrição, em dias. */
    public const MAX_DIAS = 62;

    public function __construct(
        private readonly ListaEsperaRepositoryInterface $lista,
        private readonly PacienteDirectory $pacientes,
        private readonly MedicoDirectory $medicos,
        private readonly InstituicaoDirectory $instituicoes,
        private readonly AgendaProvider $agenda,
    ) {}

    /** @return list<EntradaEsperaView> */
    public function listar(string $userId): array
    {
        return $this->vistas($this->lista->dosPacientes($this->pacientes->idsDaContaComArquivados($userId)));
    }

    public function inscrever(string $userId, NovaEntradaEsperaData $dados): EntradaEsperaView
    {
        if (! $this->pacientes->utilizadorRepresenta($userId, $dados->pacienteId)) {
            throw new DomainException('Só se pode inscrever a si ou aos seus dependentes.', 403);
        }
        $medico = $this->medicos->find($dados->medicoId);
        if ($medico === null || ! $medico->activo || ! $this->instituicoes->isActiva($medico->instituicaoId)) {
            throw new DomainException('Médico não encontrado.', 404);
        }
        if (! $medico->atende($dados->especialidadeId)) {
            throw new DomainException('O médico não atende esta especialidade.');
        }
        if ($dados->modalidade === Modalidade::Teleconsulta && ! $medico->aceitaTeleconsulta) {
            throw new DomainException('Este médico não faz teleconsultas.');
        }
        if ($dados->de->lessThan(CarbonImmutable::today()) || $dados->ate->lessThan($dados->de) || $dados->de->diffInDays($dados->ate) > self::MAX_DIAS) {
            throw new DomainException('Escolha um intervalo entre hoje e os próximos '.self::MAX_DIAS.' dias.');
        }

        $existente = $this->lista->doPacienteComMedico($dados->pacienteId, $medico->id);
        if ($existente === null && $this->lista->contarDaConta($userId) >= self::MAX_POR_CONTA) {
            throw new DomainException('Já tem '.self::MAX_POR_CONTA.' inscrições na lista de espera. Saia de alguma antes de se inscrever noutra.');
        }

        $atributos = [
            'user_id' => $userId,
            'paciente_id' => $dados->pacienteId,
            'medico_id' => $medico->id,
            'especialidade_id' => $dados->especialidadeId,
            'instituicao_id' => $medico->instituicaoId,
            'modalidade' => $dados->modalidade,
            'de' => $dados->de->toDateString(),
            'ate' => $dados->ate->toDateString(),
        ];
        /** @var EntradaListaEspera $entrada */
        $entrada = $existente ? $this->lista->update($existente, $atributos) : $this->lista->create($atributos);

        return $this->vistas(collect([$entrada]))[0];
    }

    public function sair(string $userId, string $id): void
    {
        $entrada = $this->lista->find($id);
        if ($entrada === null || ! in_array($entrada->paciente_id, $this->pacientes->idsDaContaComArquivados($userId), true)) {
            throw new DomainException('Inscrição não encontrada.', 404);
        }
        $this->lista->delete($entrada);
    }

    /** Uma consulta foi cancelada: se o horário ficou mesmo livre, avisa quem espera por esse médico nesse dia. */
    public function avisarVaga(MarcacaoSummary $cancelada): int
    {
        $inicio = CarbonImmutable::parse($cancelada->inicio)->setTimezone(config('app.timezone'));
        if ($inicio->isPast()) {
            return 0;
        }

        $entradas = $this->lista->paraVaga($cancelada->medicoId, $inicio)
            ->reject(fn (EntradaListaEspera $e) => $e->paciente_id === $cancelada->pacienteId);
        if ($entradas->isEmpty()) {
            return 0;
        }

        $pacientes = $this->pacientes->findMany($entradas->pluck('paciente_id')->unique()->values()->all());
        $especialidades = $this->medicos->nomesEspecialidades($entradas->pluck('especialidade_id')->unique()->values()->all());
        $livre = [];
        $avisados = 0;

        foreach ($entradas as $entrada) {
            /** @var EntradaListaEspera $entrada */
            $modalidade = $entrada->modalidade->value;
            // A vaga pode já não existir (ex.: reocupada, ausência do médico, já dentro da antecedência mínima).
            $livre[$modalidade] ??= $this->agenda->vagaEm($cancelada->medicoId, $inicio, $modalidade) !== null;
            $paciente = $pacientes[$entrada->paciente_id] ?? null;
            // Um dependente arquivado já não pode marcar: não vale a pena avisá-lo.
            if (! $livre[$modalidade] || $paciente === null || ! $this->pacientes->utilizadorRepresenta($entrada->user_id, $entrada->paciente_id)) {
                continue;
            }

            $this->lista->update($entrada, ['ultimo_aviso_em' => now()]);
            VagaLibertadaParaEspera::dispatch(
                $entrada->id, $entrada->user_id, $entrada->paciente_id, $paciente->nome,
                $cancelada->medicoId, $cancelada->medicoNome, $entrada->especialidade_id,
                $especialidades[$entrada->especialidade_id] ?? $cancelada->especialidadeNome,
                $cancelada->instituicaoNome, $modalidade, $inicio->toIso8601String(),
            );
            $avisados++;
        }

        return $avisados;
    }

    /** Quem marca com o médico sai da lista de espera desse médico. */
    public function retirarAoMarcar(MarcacaoSummary $criada): void
    {
        $entrada = $this->lista->doPacienteComMedico($criada->pacienteId, $criada->medicoId);
        if ($entrada !== null) {
            $this->lista->delete($entrada);
        }
    }

    /**
     * @param  Collection<int, EntradaListaEspera>  $entradas
     * @return list<EntradaEsperaView>
     */
    private function vistas(Collection $entradas): array
    {
        $pacientes = $this->pacientes->findMany($entradas->pluck('paciente_id')->unique()->values()->all());
        $medicos = $this->medicos->findMany($entradas->pluck('medico_id')->unique()->values()->all());
        $especialidades = $this->medicos->nomesEspecialidades($entradas->pluck('especialidade_id')->unique()->values()->all());
        $instituicoes = $this->instituicoes->findMany($entradas->pluck('instituicao_id')->unique()->values()->all());

        return $entradas->map(fn (EntradaListaEspera $e) => new EntradaEsperaView(
            id: $e->id,
            pacienteId: $e->paciente_id,
            pacienteNome: $pacientes[$e->paciente_id]->nome ?? '—',
            medicoId: $e->medico_id,
            medicoNome: $medicos[$e->medico_id]->nome ?? '—',
            especialidadeId: $e->especialidade_id,
            especialidadeNome: $especialidades[$e->especialidade_id] ?? '—',
            instituicaoNome: $instituicoes[$e->instituicao_id]->nome ?? '—',
            modalidade: $e->modalidade->value,
            de: $e->de->toDateString(),
            ate: $e->ate->toDateString(),
            ultimoAvisoEm: $e->ultimo_aviso_em?->toIso8601String(),
        ))->values()->all();
    }
}
