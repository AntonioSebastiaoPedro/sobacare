<?php

namespace Modules\Marcacoes\Services;

use Illuminate\Support\Collection;
use Modules\CorpoClinico\Contracts\MedicoDirectory;
use Modules\Instituicoes\Contracts\InstituicaoDirectory;
use Modules\Marcacoes\Contracts\DTOs\MarcacaoSummary;
use Modules\Marcacoes\Enums\EstadoMarcacao;
use Modules\Marcacoes\Models\Marcacao;
use Modules\Pacientes\Contracts\PacienteDirectory;

/**
 * Junta às marcações os nomes que vivem nos outros módulos (médico, especialidade, instituição, unidade,
 * paciente), em lote: uma consulta por módulo, qualquer que seja o número de marcações.
 */
class MarcacaoApresentador
{
    public function __construct(
        private readonly MedicoDirectory $medicos,
        private readonly InstituicaoDirectory $instituicoes,
        private readonly PacienteDirectory $pacientes,
    ) {}

    public function um(Marcacao $marcacao): MarcacaoSummary
    {
        return $this->varios(collect([$marcacao]))[0];
    }

    /**
     * @param  Collection<int, Marcacao>  $marcacoes
     * @return list<MarcacaoSummary>
     */
    public function varios(Collection $marcacoes): array
    {
        if ($marcacoes->isEmpty()) {
            return [];
        }

        $medicos = $this->medicos->findMany($marcacoes->pluck('medico_id')->unique()->values()->all());
        $especialidades = $this->medicos->nomesEspecialidades($marcacoes->pluck('especialidade_id')->unique()->values()->all());
        $instituicoes = $this->instituicoes->findMany($marcacoes->pluck('instituicao_id')->unique()->values()->all());
        $unidades = $this->instituicoes->findUnidades($marcacoes->pluck('unidade_id')->filter()->unique()->values()->all());
        $pacientes = $this->pacientes->findMany($marcacoes->pluck('paciente_id')->unique()->values()->all());
        $gabinetes = [];

        return $marcacoes->map(function (Marcacao $m) use ($medicos, $especialidades, $instituicoes, $unidades, $pacientes, &$gabinetes) {
            $unidade = $m->unidade_id ? ($unidades[$m->unidade_id] ?? null) : null;
            $paciente = $pacientes[$m->paciente_id] ?? null;
            $chave = $m->instituicao_id.'|'.$m->especialidade_id;
            $gabinetes[$chave] ??= $this->medicos->oferta($m->instituicao_id, $m->especialidade_id)?->gabinete;

            return new MarcacaoSummary(
                id: $m->id,
                codigo: $m->codigo,
                estado: $m->estado->value,
                canal: $m->canal->value,
                modalidade: $m->modalidade->value,
                inicio: $m->inicio->toIso8601String(),
                fim: $m->fim->toIso8601String(),
                instituicaoId: $m->instituicao_id,
                instituicaoNome: $instituicoes[$m->instituicao_id]->nome ?? '—',
                unidadeId: $m->unidade_id,
                unidadeNome: $unidade?->nome,
                unidadeEndereco: $unidade ? implode(', ', array_filter([$unidade->endereco, $unidade->municipio])) : null,
                medicoId: $m->medico_id,
                medicoNome: $medicos[$m->medico_id]->nome ?? '—',
                especialidadeId: $m->especialidade_id,
                especialidadeNome: $especialidades[$m->especialidade_id] ?? '—',
                gabinete: $gabinetes[$chave],
                pacienteId: $m->paciente_id,
                pacienteNome: $paciente->nome ?? '—',
                pacienteProcesso: $paciente?->processo,
                pacienteTelefone: $paciente?->telefone,
                pacienteEmail: $paciente?->email,
                contaUserId: $paciente?->contaUserId,
                observacoes: $m->observacoes,
                motivoCancelamento: $m->motivo_cancelamento,
                canceladaPor: $m->cancelada_por,
                reagendadaDeId: $m->reagendada_de_id,
                criadaEm: $m->created_at?->toIso8601String() ?? now()->toIso8601String(),
                confirmarAte: $m->estado === EstadoMarcacao::Pendente
                    ? PrazoConfirmacao::limite($m, $instituicoes[$m->instituicao_id]->prazoConfirmacaoHoras ?? 24)->toIso8601String()
                    : null,
            );
        })->values()->all();
    }
}
