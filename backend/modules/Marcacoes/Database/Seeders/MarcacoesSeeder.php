<?php

namespace Modules\Marcacoes\Database\Seeders;

use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Modules\CorpoClinico\Contracts\MedicoDirectory;
use Modules\Identidade\Contracts\UserDirectory;
use Modules\Instituicoes\Contracts\InstituicaoDirectory;
use Modules\Marcacoes\Enums\Canal;
use Modules\Marcacoes\Enums\EstadoMarcacao;
use Modules\Marcacoes\Enums\Modalidade;
use Modules\Marcacoes\Models\Marcacao;
use Modules\Pacientes\Contracts\PacienteDirectory;

/**
 * Histórico de demonstração para a família Gaspar: consultas passadas (realizadas, uma falta, uma cancelada).
 * Gravadas directamente (no passado não há vagas a validar); as futuras marcam-se pelo portal.
 */
class MarcacoesSeeder extends Seeder
{
    public function __construct(
        private readonly UserDirectory $users,
        private readonly PacienteDirectory $pacientes,
        private readonly InstituicaoDirectory $instituicoes,
        private readonly MedicoDirectory $medicos,
    ) {}

    public function run(): void
    {
        $paulo = $this->users->findByEmail('paulo.gaspar@sobacare.ao');
        $clinica = $this->instituicoes->findBySlug('clinica-sagrada-esperanca');
        if ($paulo === null || $clinica === null || Marcacao::query()->withoutGlobalScopes()->exists()) {
            return;
        }

        $familia = array_values($this->pacientes->findMany($this->pacientes->idsDaConta($paulo->id)));
        $medicos = $this->medicos->daInstituicao($clinica->id);
        $porNome = fn (string $nome) => collect($medicos)->first(fn ($m) => str_contains($m->nome, $nome));
        $paciente = fn (string $nome) => collect($familia)->first(fn ($p) => str_starts_with($p->nome, $nome));

        $historico = [
            ['Paulo', 'Ndongala', '-60 days 10:00', EstadoMarcacao::Concluida, 'Primeira consulta de avaliação de palpitações.'],
            ['Paulo', 'Ndongala', '-25 days 08:30', EstadoMarcacao::Concluida, 'Controlo de hipertensão arterial.'],
            ['Moisés', 'Nair', '-40 days 09:00', EstadoMarcacao::Concluida, 'Sintomas gripais.'],
            ['Helena', 'Esperança', '-15 days 11:00', EstadoMarcacao::Faltou, null],
            ['Sofia', 'Amélia', '-10 days 09:30', EstadoMarcacao::Cancelada, null],
        ];

        foreach ($historico as [$quem, $medicoNome, $quando, $estado, $observacoes]) {
            $medico = $porNome($medicoNome);
            $doente = $paciente($quem);
            if ($medico === null || $doente === null) {
                continue;
            }
            $inicio = CarbonImmutable::parse($quando);
            // Datas coerentes: marcada 3 dias antes, confirmada umas horas depois do pedido.
            $marcadaEm = $inicio->subDays(3)->setTime(9, 15);

            Marcacao::query()->withoutGlobalScopes()->create([
                'codigo' => 'MC-'.Str::upper(Str::random(6)),
                'instituicao_id' => $clinica->id,
                'unidade_id' => $medico->unidadeId,
                'medico_id' => $medico->id,
                'especialidade_id' => $medico->especialidades[0]['id'],
                'paciente_id' => $doente->id,
                'marcado_por' => $paulo->id,
                'canal' => Canal::PortalUtente,
                'inicio' => $inicio,
                'fim' => $inicio->addMinutes(30),
                'modalidade' => Modalidade::Presencial,
                'estado' => $estado,
                'observacoes' => $observacoes,
                'confirmada_em' => $marcadaEm->addHours(4),
                'cancelada_em' => $estado === EstadoMarcacao::Cancelada ? $inicio->subDay() : null,
                'cancelada_por' => $estado === EstadoMarcacao::Cancelada ? 'utente' : null,
                'motivo_cancelamento' => $estado === EstadoMarcacao::Cancelada ? 'Imprevisto familiar' : null,
                'lembrete_enviado_em' => $inicio->subDay(),
            ])->forceFill(['created_at' => $marcadaEm, 'updated_at' => $inicio])->saveQuietly();
            $this->pacientes->vincularInstituicao($doente->id, $clinica->id);
        }
    }
}
