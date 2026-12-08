<?php

use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Modules\Agenda\Enums\ModalidadeHorario;
use Modules\Agenda\Models\Horario;
use Modules\CorpoClinico\Models\Especialidade;
use Modules\CorpoClinico\Models\EspecialidadeInstituicao;
use Modules\CorpoClinico\Models\Medico;
use Modules\Identidade\Models\User;
use Modules\Instituicoes\Enums\PapelMembro;
use Modules\Instituicoes\Models\Instituicao;
use Modules\Instituicoes\Models\Membro;
use Modules\Instituicoes\Models\Unidade;
use Modules\Pacientes\Models\Paciente;

/*
| Ajudas partilhadas pelos testes dos módulos (montam cenários com dados de vários módulos;
| o código de produção continua a falar entre módulos só por contratos).
*/

/** Cria um membro da equipa (staff) de uma instituição. */
function staff(Instituicao $instituicao, PapelMembro $papel = PapelMembro::Admin): User
{
    $user = User::factory()->staff()->create();
    Membro::query()->create(['instituicao_id' => $instituicao->id, 'user_id' => $user->id, 'papel' => $papel]);

    return $user;
}

/**
 * Cenário de consultas: instituição activa com unidade, Cardiologia oferecida, um médico com turno
 * às terças 08:00–12:00 (consultas de 30 min) e um utente com ficha de paciente.
 * O relógio fica na segunda-feira 7/12/2026 às 07:00 (Luanda).
 *
 * @return array{instituicao: Instituicao, unidade: Unidade, medico: Medico, especialidade: Especialidade, utente: User, paciente: Paciente}
 */
function cenarioConsulta(): array
{
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-07 07:00'));
    Carbon::setTestNow(Carbon::parse('2026-12-07 07:00'));

    $instituicao = Instituicao::factory()->create();
    $unidade = Unidade::factory()->create(['instituicao_id' => $instituicao->id, 'principal' => true]);
    $especialidade = Especialidade::query()->create(['nome' => 'Cardiologia', 'codigo' => 'COD-CARD']);
    EspecialidadeInstituicao::query()->create(['instituicao_id' => $instituicao->id, 'especialidade_id' => $especialidade->id, 'gabinete' => 'Gabinete 102']);
    $medico = Medico::factory()->create(['instituicao_id' => $instituicao->id, 'unidade_id' => $unidade->id, 'nome' => 'Dr. Mateus Ndongala']);
    $medico->especialidades()->attach($especialidade);
    Horario::query()->create([
        'instituicao_id' => $instituicao->id, 'medico_id' => $medico->id, 'unidade_id' => $unidade->id,
        'dia_semana' => 2, 'hora_inicio' => '08:00', 'hora_fim' => '12:00', 'duracao_slot_min' => 30,
        'modalidade' => ModalidadeHorario::Presencial,
    ]);
    $utente = User::factory()->create(['nome' => 'Paulo Gaspar', 'email' => 'paulo@exemplo.ao', 'telefone' => '+244923451882']);
    $paciente = Paciente::factory()->create([
        'user_id' => $utente->id, 'nome' => 'Paulo Gaspar', 'email' => 'paulo@exemplo.ao', 'telefone' => '+244923451882',
    ]);

    return compact('instituicao', 'unidade', 'medico', 'especialidade', 'utente', 'paciente');
}

/** Corpo de um pedido de marcação para o cenário (terça 8/12 às $hora). */
function pedidoMarcacao(array $c, string $hora = '09:00', array $override = []): array
{
    return array_merge([
        'paciente_id' => $c['paciente']->id,
        'medico_id' => $c['medico']->id,
        'especialidade_id' => $c['especialidade']->id,
        'inicio' => "2026-12-08T{$hora}:00+01:00",
        'modalidade' => 'presencial',
    ], $override);
}
