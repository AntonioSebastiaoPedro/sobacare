<?php

use Carbon\CarbonImmutable;
use Modules\Agenda\Contracts\AgendaProvider;
use Modules\Agenda\Contracts\DTOs\Intervalo;
use Modules\Agenda\Contracts\OcupacaoProvider;
use Modules\Agenda\Enums\ModalidadeHorario;
use Modules\Agenda\Models\Bloqueio;
use Modules\Agenda\Models\Horario;
use Modules\CorpoClinico\Models\Medico;
use Modules\Instituicoes\Enums\PapelMembro;
use Modules\Instituicoes\Models\Instituicao;
use Modules\Instituicoes\Models\Unidade;

beforeEach(function () {
    // Segunda-feira, 7 de Dezembro de 2026, 07:00 em Luanda.
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-07 07:00'));
    $this->instituicao = Instituicao::factory()->create();
    $this->unidade = Unidade::factory()->create(['instituicao_id' => $this->instituicao->id, 'principal' => true]);
    $this->medico = Medico::factory()->create(['instituicao_id' => $this->instituicao->id, 'unidade_id' => $this->unidade->id]);
    $this->admin = staff($this->instituicao);
});

function turno(Medico $medico, int $dia, string $inicio = '08:00', string $fim = '10:00', ModalidadeHorario $modalidade = ModalidadeHorario::Presencial): Horario
{
    return Horario::query()->create([
        'instituicao_id' => $medico->instituicao_id,
        'medico_id' => $medico->id,
        'unidade_id' => $medico->unidade_id,
        'dia_semana' => $dia,
        'hora_inicio' => $inicio,
        'hora_fim' => $fim,
        'duracao_slot_min' => 30,
        'modalidade' => $modalidade,
    ]);
}

it('cria horários e recusa sobreposições do mesmo médico', function () {
    $dados = ['medico_id' => $this->medico->id, 'dia_semana' => 1, 'hora_inicio' => '08:00', 'hora_fim' => '12:00', 'duracao_slot_min' => 30, 'modalidade' => 'presencial'];

    $this->actingAs($this->admin)->postJson('/api/v1/instituicao/agenda/horarios', $dados)
        ->assertCreated()
        ->assertJsonPath('data.unidade_id', $this->unidade->id);

    $this->actingAs($this->admin)->postJson('/api/v1/instituicao/agenda/horarios', [...$dados, 'hora_inicio' => '11:00', 'hora_fim' => '13:00'])
        ->assertStatus(409);

    $this->actingAs($this->admin)->postJson('/api/v1/instituicao/agenda/horarios', [...$dados, 'hora_inicio' => '12:00', 'hora_fim' => '13:00'])
        ->assertCreated();

    $this->actingAs($this->admin)->postJson('/api/v1/instituicao/agenda/horarios', [...$dados, 'hora_fim' => '07:00'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('hora_fim');
});

it('teleconsulta só para médicos que a aceitam; médicos de outra instituição não existem', function () {
    $dados = ['medico_id' => $this->medico->id, 'dia_semana' => 2, 'hora_inicio' => '14:00', 'hora_fim' => '16:00', 'duracao_slot_min' => 20, 'modalidade' => 'teleconsulta'];
    $this->actingAs($this->admin)->postJson('/api/v1/instituicao/agenda/horarios', $dados)->assertUnprocessable();

    $alheio = Medico::factory()->create(['instituicao_id' => Instituicao::factory()->create()->id]);
    $this->actingAs($this->admin)->postJson('/api/v1/instituicao/agenda/horarios', [...$dados, 'medico_id' => $alheio->id, 'modalidade' => 'presencial'])
        ->assertNotFound();

    $this->actingAs(staff($this->instituicao, PapelMembro::Recepcionista))->postJson('/api/v1/instituicao/agenda/horarios', $dados)->assertForbidden();
});

it('gera as vagas a partir dos horários semanais', function () {
    turno($this->medico, 1); // segunda 08:00–10:00
    turno($this->medico, 3, '14:00', '15:00'); // quarta

    $vagas = app(AgendaProvider::class)->vagas($this->medico->id, CarbonImmutable::parse('2026-12-07'), CarbonImmutable::parse('2026-12-13'));

    expect(array_map(fn ($v) => $v->inicio->format('D H:i'), $vagas))
        ->toBe(['Mon 08:00', 'Mon 08:30', 'Mon 09:00', 'Mon 09:30', 'Wed 14:00', 'Wed 14:30']);
});

it('não oferece vagas passadas, bloqueadas nem ocupadas', function () {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-07 08:10')); // antecedência de 60 min → só a partir das 09:10
    turno($this->medico, 1, '08:00', '12:00');
    Bloqueio::query()->create(['instituicao_id' => $this->instituicao->id, 'medico_id' => $this->medico->id, 'inicio' => '2026-12-07 10:00', 'fim' => '2026-12-07 11:00']);

    app()->bind(OcupacaoProvider::class, fn () => new class implements OcupacaoProvider
    {
        public function ocupados(string $medicoId, CarbonImmutable $de, CarbonImmutable $ate): array
        {
            return [new Intervalo(CarbonImmutable::parse('2026-12-07 11:30'), CarbonImmutable::parse('2026-12-07 12:00'))];
        }
    });

    $vagas = app(AgendaProvider::class)->vagas($this->medico->id, CarbonImmutable::parse('2026-12-07'), CarbonImmutable::parse('2026-12-07'));

    expect(array_map(fn ($v) => $v->inicio->format('H:i'), $vagas))->toBe(['09:30', '11:00']);
});

it('filtra por modalidade e encontra a vaga exacta para marcar', function () {
    $this->medico->update(['aceita_teleconsulta' => true]);
    turno($this->medico, 1, '08:00', '09:00');
    turno($this->medico, 1, '14:00', '15:00', ModalidadeHorario::Teleconsulta);
    $agenda = app(AgendaProvider::class);
    $dia = CarbonImmutable::parse('2026-12-07');

    expect($agenda->vagas($this->medico->id, $dia, $dia, 'teleconsulta'))->toHaveCount(2)
        ->and($agenda->vagaEm($this->medico->id, CarbonImmutable::parse('2026-12-07 14:30'), 'teleconsulta'))->not->toBeNull()
        ->and($agenda->vagaEm($this->medico->id, CarbonImmutable::parse('2026-12-07 14:30'), 'presencial'))->toBeNull()
        ->and($agenda->vagaEm($this->medico->id, CarbonImmutable::parse('2026-12-07 14:10'), 'teleconsulta'))->toBeNull();
});

it('expõe as vagas aos utentes só para instituições activas', function () {
    turno($this->medico, 2);

    $this->getJson("/api/v1/medicos/{$this->medico->id}/vagas?de=2026-12-07&ate=2026-12-13")
        ->assertOk()
        ->assertJsonCount(4, 'data')
        ->assertJsonPath('data.0.inicio', '2026-12-08T08:00:00+01:00');

    $this->instituicao->update(['estado' => 'suspensa']);
    $this->getJson("/api/v1/medicos/{$this->medico->id}/vagas")->assertNotFound();
});

it('a recepção regista bloqueios e vê as vagas do seu médico', function () {
    turno($this->medico, 1);
    $recepcao = staff($this->instituicao, PapelMembro::Recepcionista);

    $this->actingAs($recepcao)->postJson('/api/v1/instituicao/agenda/bloqueios', [
        'medico_id' => $this->medico->id, 'inicio' => '2026-12-07 08:00', 'fim' => '2026-12-07 09:00', 'motivo' => 'Formação',
    ])->assertCreated();

    $this->actingAs($recepcao)->getJson("/api/v1/instituicao/agenda/vagas?medico_id={$this->medico->id}&de=2026-12-07&ate=2026-12-07")
        ->assertOk()
        ->assertJsonCount(2, 'data');
});
