<?php

namespace Modules\Agenda\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Agenda\Enums\ModalidadeHorario;
use Modules\Agenda\Models\Horario;
use Modules\CorpoClinico\Contracts\MedicoDirectory;
use Modules\Instituicoes\Contracts\InstituicaoDirectory;

/** Escalas de demonstração: dias úteis de manhã (presencial) e, para quem faz teleconsulta, terça e quinta à tarde. */
class AgendaSeeder extends Seeder
{
    public function __construct(
        private readonly InstituicaoDirectory $instituicoes,
        private readonly MedicoDirectory $medicos,
    ) {}

    public function run(): void
    {
        $clinica = $this->instituicoes->findBySlug('clinica-sagrada-esperanca');
        if ($clinica === null) {
            return;
        }

        foreach ($this->medicos->daInstituicao($clinica->id) as $indice => $medico) {
            Horario::query()->withoutGlobalScopes()->where('medico_id', $medico->id)->delete();

            // Turnos desencontrados para a agenda da recepção não ficar toda igual.
            [$inicio, $fim] = $indice % 2 === 0 ? ['08:00', '12:00'] : ['09:00', '13:00'];
            foreach ([1, 2, 3, 4, 5] as $dia) {
                Horario::query()->withoutGlobalScopes()->create([
                    'instituicao_id' => $clinica->id,
                    'medico_id' => $medico->id,
                    'unidade_id' => $medico->unidadeId,
                    'dia_semana' => $dia,
                    'hora_inicio' => $inicio,
                    'hora_fim' => $fim,
                    'duracao_slot_min' => 30,
                    'modalidade' => ModalidadeHorario::Presencial,
                ]);
            }

            if ($medico->aceitaTeleconsulta) {
                foreach ([2, 4] as $dia) {
                    Horario::query()->withoutGlobalScopes()->create([
                        'instituicao_id' => $clinica->id,
                        'medico_id' => $medico->id,
                        'unidade_id' => null,
                        'dia_semana' => $dia,
                        'hora_inicio' => '14:00',
                        'hora_fim' => '17:00',
                        'duracao_slot_min' => 20,
                        'modalidade' => ModalidadeHorario::Teleconsulta,
                    ]);
                }
            }
        }
    }
}
