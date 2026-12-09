<?php

namespace Modules\Marcacoes\Services\Exportacao;

use Modules\Marcacoes\Contracts\DTOs\MarcacaoSummary;
use Modules\Marcacoes\Repositories\Contracts\MarcacaoRepositoryInterface;
use Modules\Marcacoes\Services\MarcacaoApresentador;
use Modules\Pacientes\Contracts\PacienteDirectory;
use Modules\Shared\Contracts\PersonalDataExporter;

/** Consultas do utente e dos dependentes na exportação de dados pessoais. */
class ConsultasExporter implements PersonalDataExporter
{
    public function __construct(
        private readonly MarcacaoRepositoryInterface $marcacoes,
        private readonly MarcacaoApresentador $apresentador,
        private readonly PacienteDirectory $pacientes,
    ) {}

    public function section(): string
    {
        return 'consultas';
    }

    public function export(string $userId): array
    {
        $ids = $this->pacientes->idsDaContaComArquivados($userId);

        return array_map(fn (MarcacaoSummary $m) => [
            'codigo' => $m->codigo,
            'paciente' => $m->pacienteNome,
            'inicio' => $m->inicio,
            'estado' => $m->estado,
            'modalidade' => $m->modalidade,
            'especialidade' => $m->especialidadeNome,
            'medico' => $m->medicoNome,
            'instituicao' => $m->instituicaoNome,
            'unidade' => $m->unidadeNome,
            'observacoes' => $m->observacoes,
            'motivo_cancelamento' => $m->motivoCancelamento,
        ], $ids ? $this->apresentador->varios($this->marcacoes->dosPacientes($ids)) : []);
    }
}
