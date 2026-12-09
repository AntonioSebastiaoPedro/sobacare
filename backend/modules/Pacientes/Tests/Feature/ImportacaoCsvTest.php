<?php

use Illuminate\Http\UploadedFile;
use Modules\Auditoria\Models\RegistoAuditoria;
use Modules\Instituicoes\Enums\PapelMembro;
use Modules\Instituicoes\Models\Instituicao;
use Modules\Pacientes\Contracts\PacienteDirectory;
use Modules\Pacientes\Models\Paciente;

beforeEach(function () {
    $this->instituicao = Instituicao::factory()->create();
    $this->admin = staff($this->instituicao);
});

function csv(string $conteudo): UploadedFile
{
    return UploadedFile::fake()->createWithContent('pacientes.csv', $conteudo);
}

const CABECALHO = "Nome;Telefone;E-mail;B.I.;Data de nascimento;Sexo;Convénio\n";

it('pré-visualiza sem gravar e só grava ao confirmar', function () {
    $existente = Paciente::factory()->create(['bi' => '0011111LA011', 'nome' => 'Da Rede', 'user_id' => null, 'titular_id' => null]);
    $linhas = CABECALHO
        ."Efraim Chilombo;923 000 222;efraim@exemplo.ao;0012345LA042;01/03/1980;Masculino;Unitel\n"
        ."Maria Ngola;+244923000333;;;;F;\n"
        ."Da Rede Outra Vez;923000444;;0011111la011;;;\n"
        .";923000555;;;;;\n"
        ."Telefone Mau;12345;;;;;\n";

    $previa = $this->actingAs($this->admin)->post('/api/v1/instituicao/pacientes/importar', ['ficheiro' => csv($linhas)], ['Accept' => 'application/json'])->assertOk();
    $previa->assertJsonPath('data.simulacao', true)->assertJsonPath('data.total', 5)->assertJsonPath('data.novas', 2)
        ->assertJsonPath('data.ligadas', 1)->assertJsonPath('data.erros', 2);
    expect(Paciente::query()->count())->toBe(1);

    $this->actingAs($this->admin)->post('/api/v1/instituicao/pacientes/importar', ['ficheiro' => csv($linhas), 'confirmar' => 1], ['Accept' => 'application/json'])
        ->assertOk()->assertJsonPath('data.simulacao', false);

    $efraim = Paciente::query()->where('bi', '0012345LA042')->sole();
    expect(Paciente::query()->count())->toBe(3) // a da rede foi ligada, não criada
        ->and($efraim->telefone)->toBe('+244923000222')
        ->and($efraim->data_nascimento->toDateString())->toBe('1980-03-01')
        ->and($efraim->sexo)->toBe('M')
        ->and(app(PacienteDirectory::class)->conhecidoPelaInstituicao($this->instituicao->id, $efraim->id))->toBeTrue()
        // A ficha da rede foi ligada sem alterar os dados dela.
        ->and(app(PacienteDirectory::class)->conhecidoPelaInstituicao($this->instituicao->id, $existente->id))->toBeTrue()
        ->and($existente->refresh()->nome)->toBe('Da Rede')
        ->and(RegistoAuditoria::query()->where('accao', 'paciente.importacao')->count())->toBe(1);

    // Importar o mesmo ficheiro outra vez não cria nada: ficam como já existentes.
    $this->actingAs($this->admin)->post('/api/v1/instituicao/pacientes/importar', ['ficheiro' => csv($linhas), 'confirmar' => 1], ['Accept' => 'application/json'])
        ->assertJsonPath('data.existentes', 2);
});

it('aceita vírgulas, BOM e UTF-8, e diz porque falha cada linha', function () {
    $conteudo = "\xEF\xBB\xBFnome,telefone,bi\nAna Silva,923000111,0012345LA042\nBeto Costa,923000222,0012345LA042\nCarla,923000333,\n";

    $r = $this->actingAs($this->admin)->post('/api/v1/instituicao/pacientes/importar', ['ficheiro' => csv($conteudo)], ['Accept' => 'application/json'])->assertOk();
    $r->assertJsonPath('data.novas', 2)->assertJsonPath('data.erros', 1);

    $erros = collect($r->json('data.linhas'))->where('estado', 'erro')->values();
    expect($erros)->toHaveCount(1)->and($erros[0]['linha'])->toBe(3)->and($erros[0]['mensagem'])->toContain('B.I. repetido no ficheiro');
});

it('recusa ficheiros sem cabeçalho certo e a recepção', function () {
    $this->actingAs($this->admin)->post('/api/v1/instituicao/pacientes/importar', ['ficheiro' => csv("a;b\n1;2\n")], ['Accept' => 'application/json'])
        ->assertUnprocessable()->assertJsonPath('code', 'CSV_CABECALHO');
    $this->actingAs($this->admin)->post('/api/v1/instituicao/pacientes/importar', ['ficheiro' => csv('so uma linha')], ['Accept' => 'application/json'])
        ->assertUnprocessable()->assertJsonPath('code', 'CSV_VAZIO');

    $recepcao = staff($this->instituicao, PapelMembro::Recepcionista);
    $this->actingAs($recepcao)->post('/api/v1/instituicao/pacientes/importar', ['ficheiro' => csv(CABECALHO."X Y Z;923000111;;;;;\n")], ['Accept' => 'application/json'])->assertForbidden();
});
