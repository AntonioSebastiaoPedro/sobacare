<?php

namespace Modules\Pacientes\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Modules\Pacientes\DTOs\NovoPacienteData;
use Modules\Pacientes\DTOs\RelatorioImportacao;
use Modules\Pacientes\Events\PacientesImportados;
use Modules\Pacientes\Repositories\Contracts\PacienteRepositoryInterface;
use Modules\Shared\Exceptions\DomainException;
use Modules\Shared\Tenancy\TenantContext;

/**
 * Importação CSV de pacientes (a "Importar Base CSV" da recepção): colunas nome, telefone, e-mail, B.I.,
 * data de nascimento, sexo e convénio. Pré-visualiza (sem gravar) e só grava com confirmação.
 * Um B.I. que já exista na rede liga a ficha à instituição sem alterar os dados dela.
 */
class ImportacaoService
{
    public const MAX_LINHAS_FICHEIRO = 5000;

    /** Linhas detalhadas no relatório (as restantes só contam nos totais). */
    public const MAX_LINHAS_RELATORIO = 200;

    private const COLUNAS = [
        'nome' => 'nome', 'telefone' => 'telefone', 'telemovel' => 'telefone', 'contacto' => 'telefone',
        'email' => 'email', 'e-mail' => 'email', 'bi' => 'bi', 'b.i.' => 'bi', 'bilhete' => 'bi',
        'data_nascimento' => 'data_nascimento', 'nascimento' => 'data_nascimento', 'data de nascimento' => 'data_nascimento',
        'sexo' => 'sexo', 'genero' => 'sexo', 'convenio' => 'convenio', 'seguro' => 'convenio',
    ];

    public function __construct(
        private readonly PacienteRepositoryInterface $pacientes,
        private readonly PacienteService $servico,
        private readonly TenantContext $tenant,
    ) {}

    public function importar(string $conteudo, bool $confirmar): RelatorioImportacao
    {
        $instituicaoId = $this->tenant->requireInstituicaoId();
        $linhas = $this->ler($conteudo);

        $novas = $ligadas = $existentes = $erros = 0;
        $detalhes = [];
        $bisNoFicheiro = [];
        $aGravar = [];

        foreach ($linhas as $numero => $campos) {
            $nome = (string) ($campos['nome'] ?? '');
            [$dados, $problema] = $this->validar($campos);

            if ($problema === null && $dados->bi !== null && isset($bisNoFicheiro[$dados->bi])) {
                $problema = "B.I. repetido no ficheiro (linha {$bisNoFicheiro[$dados->bi]}).";
            }
            if ($problema !== null || $dados === null) {
                $erros++;
                $detalhes[] = ['linha' => $numero, 'nome' => $nome, 'estado' => 'erro', 'mensagem' => $problema ?? 'Linha inválida.'];

                continue;
            }
            if ($dados->bi !== null) {
                $bisNoFicheiro[$dados->bi] = $numero;
            }

            $existente = $dados->bi !== null ? $this->pacientes->findByBi($dados->bi) : null;
            if ($existente !== null && $this->pacientes->vinculado($existente->id, $instituicaoId)) {
                $existentes++;
                $detalhes[] = ['linha' => $numero, 'nome' => $nome, 'estado' => 'existente', 'mensagem' => 'Já é paciente da instituição (B.I. igual): ignorada.'];
            } elseif ($existente !== null) {
                $ligadas++;
                $detalhes[] = ['linha' => $numero, 'nome' => $nome, 'estado' => 'ligada', 'mensagem' => 'Ficha já existente na rede (B.I. igual): é ligada à instituição sem alterar os dados.'];
                $aGravar[] = $dados;
            } else {
                $novas++;
                $aGravar[] = $dados;
            }
        }

        if ($confirmar && $aGravar !== []) {
            DB::transaction(function () use ($aGravar) {
                foreach ($aGravar as $dados) {
                    $this->servico->registarNaRecepcao($dados);
                }
            });
            PacientesImportados::dispatch($instituicaoId, (string) $this->tenant->userId(), $novas, $ligadas);
        }

        return new RelatorioImportacao(
            simulacao: ! $confirmar,
            total: count($linhas),
            novas: $novas,
            ligadas: $ligadas,
            existentes: $existentes,
            erros: $erros,
            linhas: array_slice($detalhes, 0, self::MAX_LINHAS_RELATORIO),
        );
    }

    /** @return array<int, array<string, string>> número da linha do ficheiro => campos por coluna */
    private function ler(string $conteudo): array
    {
        $conteudo = preg_replace('/^\xEF\xBB\xBF/', '', $conteudo) ?? $conteudo;
        if (! mb_check_encoding($conteudo, 'UTF-8')) {
            $conteudo = mb_convert_encoding($conteudo, 'UTF-8', 'ISO-8859-1');
        }
        $texto = preg_split('/\r\n|\n|\r/', trim($conteudo)) ?: [];
        if (count($texto) < 2) {
            throw new DomainException('O ficheiro está vazio: precisa de uma linha de cabeçalho e pelo menos um paciente.', 422, 'CSV_VAZIO');
        }
        if (count($texto) - 1 > self::MAX_LINHAS_FICHEIRO) {
            throw new DomainException('O ficheiro tem mais de '.self::MAX_LINHAS_FICHEIRO.' linhas. Divida-o em ficheiros mais pequenos.', 422, 'CSV_GRANDE');
        }

        $separador = substr_count($texto[0], ';') >= substr_count($texto[0], ',') ? ';' : ',';
        $colunas = array_map(
            fn (?string $c) => self::COLUNAS[Str::of((string) $c)->ascii()->lower()->trim()->toString()] ?? null,
            str_getcsv($texto[0], $separador, '"', ''),
        );
        if (! in_array('nome', $colunas, true) || ! in_array('telefone', $colunas, true)) {
            throw new DomainException('O cabeçalho tem de ter, pelo menos, as colunas "nome" e "telefone".', 422, 'CSV_CABECALHO');
        }

        $linhas = [];
        foreach (array_slice($texto, 1, null, true) as $indice => $linha) {
            if (trim($linha) === '') {
                continue;
            }
            $valores = str_getcsv($linha, $separador, '"', '');
            $campos = [];
            foreach ($colunas as $posicao => $coluna) {
                if ($coluna !== null) {
                    $campos[$coluna] = trim((string) ($valores[$posicao] ?? ''));
                }
            }
            $linhas[$indice + 1] = $campos;
        }

        return $linhas;
    }

    /** @param array<string, string> $campos @return array{0: NovoPacienteData|null, 1: string|null} */
    private function validar(array $campos): array
    {
        $telefone = preg_replace('/[\s\-().]/', '', $campos['telefone'] ?? '') ?? '';
        if (preg_match('/^9\d{8}$/', $telefone) === 1) {
            $telefone = '+244'.$telefone;
        }
        $bi = ($campos['bi'] ?? '') !== '' ? mb_strtoupper(preg_replace('/\s+/', '', $campos['bi']) ?? '') : null;
        $nascimento = $this->data($campos['data_nascimento'] ?? '');
        $sexo = $this->sexo($campos['sexo'] ?? '');

        $validador = Validator::make([
            'nome' => $campos['nome'] ?? '', 'telefone' => $telefone, 'email' => ($campos['email'] ?? '') ?: null, 'bi' => $bi,
            'data_nascimento' => $nascimento, 'sexo' => $sexo, 'convenio' => ($campos['convenio'] ?? '') ?: null,
        ], [
            'nome' => ['required', 'string', 'min:3', 'max:150'],
            'telefone' => ['required', 'string', 'regex:/^\+?244\d{9}$/'],
            'email' => ['nullable', 'email', 'max:160'],
            'bi' => ['nullable', 'string', 'regex:/^\d{6,9}[A-Z]{2}\d{3}$/'],
            'data_nascimento' => ['nullable', 'date', 'before:tomorrow'],
            'sexo' => ['nullable', 'in:M,F'],
            'convenio' => ['nullable', 'string', 'max:80'],
        ], [], ['nome' => 'nome', 'telefone' => 'telefone', 'email' => 'e-mail', 'bi' => 'B.I.', 'data_nascimento' => 'data de nascimento', 'sexo' => 'sexo', 'convenio' => 'convénio']);

        if ($validador->fails()) {
            return [null, (string) $validador->errors()->first()];
        }

        return [new NovoPacienteData($campos['nome'], $telefone, ($campos['email'] ?? '') ?: null, $bi, $nascimento, $sexo, ($campos['convenio'] ?? '') ?: null), null];
    }

    /** Aceita 2026-12-31 e 31/12/2026. */
    private function data(string $valor): ?string
    {
        if ($valor === '') {
            return null;
        }
        if (preg_match('#^(\d{1,2})[/\-.](\d{1,2})[/\-.](\d{4})$#', $valor, $m) === 1) {
            return sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
        }

        return $valor;
    }

    private function sexo(string $valor): ?string
    {
        return match (mb_strtolower(trim($valor))) {
            'm', 'masculino', 'homem' => 'M',
            'f', 'feminino', 'mulher' => 'F',
            '' => null,
            default => mb_strtoupper($valor),
        };
    }
}
