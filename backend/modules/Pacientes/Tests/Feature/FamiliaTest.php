<?php

use Modules\Identidade\Models\User;
use Modules\Pacientes\Contracts\PacienteDirectory;
use Modules\Pacientes\Models\Paciente;

beforeEach(function () {
    $this->utente = User::factory()->create(['nome' => 'Paulo Gaspar']);
    $this->ficha = Paciente::factory()->create(['user_id' => $this->utente->id, 'nome' => 'Paulo Gaspar']);
});

function dependente(array $override = []): array
{
    return array_merge(['nome' => 'Moisés Gaspar', 'parentesco' => 'Filho', 'data_nascimento' => '2015-04-02', 'sexo' => 'M', 'bi' => '0098174 LA088'], $override);
}

it('adiciona dependentes à família e marca consultas para eles', function () {
    $id = $this->actingAs($this->utente)->postJson('/api/v1/utente/dependentes', dependente())
        ->assertCreated()
        ->assertJsonPath('data.parentesco', 'Filho')
        ->assertJsonPath('data.bi', '0098174LA088')
        ->assertJsonPath('data.titular', false)
        ->json('data.id');

    $this->actingAs($this->utente)->getJson('/api/v1/utente/pacientes')
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.titular', true);

    expect(app(PacienteDirectory::class)->utilizadorRepresenta($this->utente->id, $id))->toBeTrue();
});

it('recusa B.I. repetido e parentescos desconhecidos', function () {
    Paciente::factory()->create(['bi' => '0098174LA088']);

    $this->actingAs($this->utente)->postJson('/api/v1/utente/dependentes', dependente())
        ->assertStatus(409)
        ->assertJsonPath('code', 'BI_EM_USO');
    $this->actingAs($this->utente)->postJson('/api/v1/utente/dependentes', dependente(['bi' => null, 'parentesco' => 'Vizinho']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('parentesco');
});

it('remove (arquiva) um dependente e não mexe nos de outras contas', function () {
    $id = $this->actingAs($this->utente)->postJson('/api/v1/utente/dependentes', dependente())->json('data.id');
    $outro = User::factory()->create();
    Paciente::factory()->create(['user_id' => $outro->id]);

    $this->actingAs($outro)->deleteJson("/api/v1/utente/dependentes/{$id}")->assertNotFound();
    $this->actingAs($this->utente)->deleteJson("/api/v1/utente/dependentes/{$id}")->assertNoContent();

    expect(Paciente::withTrashed()->find($id)->trashed())->toBeTrue();
    $this->actingAs($this->utente)->getJson('/api/v1/utente/pacientes')->assertJsonCount(1, 'data');
});

it('actualiza a ficha e acompanha o nome e os contactos da conta', function () {
    $this->actingAs($this->utente)->putJson('/api/v1/utente/ficha', ['bi' => '0029314LA032', 'data_nascimento' => '1986-03-14', 'convenio' => 'ENSA'])
        ->assertOk()
        ->assertJsonPath('data.convenio', 'ENSA')
        ->assertJsonPath('data.idade', fn ($idade) => $idade >= 40);

    $this->actingAs($this->utente)->putJson('/api/v1/conta/perfil', ['nome' => 'Paulo D. Gaspar', 'email' => 'novo@exemplo.ao', 'telefone' => '+244923000111'])->assertOk();

    expect($this->ficha->refresh())
        ->nome->toBe('Paulo D. Gaspar')
        ->email->toBe('novo@exemplo.ao')
        ->telefone->toBe('+244923000111');
});

it('exporta a ficha, os dependentes e as consultas (Lei n.º 22/11)', function () {
    $this->actingAs($this->utente)->postJson('/api/v1/utente/dependentes', dependente())->assertCreated();

    $this->actingAs($this->utente)->getJson('/api/v1/conta/exportar')
        ->assertOk()
        ->assertJsonCount(2, 'fichas_de_paciente')
        ->assertJsonPath('consultas', []);
});
