<?php

namespace Modules\Relatorios\Services;

use Modules\Instituicoes\Contracts\InstituicaoDirectory;
use Modules\Marcacoes\Contracts\DTOs\MarcacaoSummary;
use Modules\Marcacoes\Contracts\MarcacaoDirectory;
use Modules\Relatorios\DTOs\PeriodoRelatorio;
use Modules\Shared\Exceptions\DomainException;
use Modules\Shared\Tenancy\TenantContext;

/**
 * Exportações CSV (separador ";" e BOM UTF-8: o Excel em português abre-as directamente).
 * Segundo a tabela de planos (secção 10), o plano START não inclui exportação de relatórios.
 */
class ExportacaoService
{
    public function __construct(
        private readonly MarcacaoDirectory $marcacoes,
        private readonly InstituicaoDirectory $instituicoes,
        private readonly TenantContext $tenant,
    ) {}

    public static function planoPermiteExportar(string $plano): bool
    {
        return $plano !== 'start';
    }

    /** Consultas da instituição do contexto. */
    public function consultasDaInstituicao(PeriodoRelatorio $periodo): string
    {
        $instituicao = $this->instituicoes->find($this->tenant->requireInstituicaoId());
        if ($instituicao === null || ! self::planoPermiteExportar($instituicao->plano)) {
            throw new DomainException('A exportação de relatórios está disponível a partir do plano ESSENTIAL.', 403, 'PLANO_SEM_EXPORTACAO');
        }

        return $this->csvConsultas($this->marcacoes->paraExportacao($periodo->de, $periodo->ate, $instituicao->id), false);
    }

    /** Consultas de toda a rede (super-admin), sem dados de contacto dos pacientes. */
    public function consultasDaRede(PeriodoRelatorio $periodo): string
    {
        return $this->csvConsultas($this->marcacoes->paraExportacao($periodo->de, $periodo->ate), true);
    }

    /** Instituições da rede com o volume de consultas do período. */
    public function instituicoes(PeriodoRelatorio $periodo): string
    {
        $porInstituicao = $this->marcacoes->estatisticas($periodo->de, $periodo->ate)->porInstituicao;
        $linhas = [];
        foreach ($this->instituicoes->todas() as $i) {
            $linhas[] = [$i->nome, $i->tipo, $i->provincia, $i->municipio, strtoupper($i->plano), $i->modoConectividade, $i->estado, $porInstituicao[$i->id] ?? 0];
        }

        return $this->csv(['Instituição', 'Tipo', 'Província', 'Município', 'Plano', 'Conectividade', 'Estado', 'Consultas no período'], $linhas);
    }

    /** @param list<MarcacaoSummary> $marcacoes */
    private function csvConsultas(array $marcacoes, bool $rede): string
    {
        // Minimização de dados (Lei n.º 22/11): a exportação da rede leva o processo, não o nome do paciente.
        $linhas = array_map(fn (MarcacaoSummary $m) => $rede
            ? [$m->codigo, substr($m->inicio, 0, 10), substr($m->inicio, 11, 5), $m->instituicaoNome, $m->unidadeNome ?? 'Remoto', $m->especialidadeNome, $m->medicoNome, $m->pacienteProcesso ?? '', $m->modalidade, $m->canal, $m->estado, $m->motivoCancelamento ?? '']
            : [$m->codigo, substr($m->inicio, 0, 10), substr($m->inicio, 11, 5), $m->unidadeNome ?? 'Remoto', $m->especialidadeNome, $m->medicoNome, $m->pacienteNome, $m->pacienteProcesso ?? '', $m->modalidade, $m->canal, $m->estado, $m->motivoCancelamento ?? ''],
            $marcacoes);

        $cabecalho = $rede
            ? ['Código', 'Data', 'Hora', 'Instituição', 'Unidade', 'Especialidade', 'Médico', 'Processo', 'Modalidade', 'Canal', 'Estado', 'Motivo do cancelamento']
            : ['Código', 'Data', 'Hora', 'Unidade', 'Especialidade', 'Médico', 'Paciente', 'Processo', 'Modalidade', 'Canal', 'Estado', 'Motivo do cancelamento'];

        return $this->csv($cabecalho, $linhas);
    }

    /**
     * @param  list<string>  $cabecalho
     * @param  list<list<mixed>>  $linhas
     */
    private function csv(array $cabecalho, array $linhas): string
    {
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, $cabecalho, ';', escape: '');
        foreach ($linhas as $linha) {
            fputcsv($handle, $linha, ';', escape: '');
        }
        rewind($handle);
        $conteudo = (string) stream_get_contents($handle);
        fclose($handle);

        return $conteudo;
    }
}
