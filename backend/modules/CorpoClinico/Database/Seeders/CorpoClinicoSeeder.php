<?php

namespace Modules\CorpoClinico\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\CorpoClinico\Enums\Vinculo;
use Modules\CorpoClinico\Models\Especialidade;
use Modules\CorpoClinico\Models\EspecialidadeInstituicao;
use Modules\CorpoClinico\Models\Medico;
use Modules\Identidade\Contracts\DTOs\NovoUtilizadorData;
use Modules\Identidade\Contracts\UserDirectory;
use Modules\Instituicoes\Contracts\InstituicaoDirectory;

/** Catálogo de especialidades e o corpo clínico de demonstração (maquetas). */
class CorpoClinicoSeeder extends Seeder
{
    private const CATALOGO = [
        ['COD-GERAL', 'Clínica Geral'],
        ['COD-CARD', 'Cardiologia'],
        ['COD-PEDI', 'Pediatria'],
        ['COD-GINO', 'Ginecologia & Obstetrícia'],
        ['COD-ORTO', 'Ortopedia & Traumatologia'],
        ['COD-ESTO', 'Estomatologia'],
        ['COD-DERM', 'Dermatologia'],
        ['COD-OFTA', 'Oftalmologia'],
        ['COD-ORL', 'Otorrinolaringologia'],
        ['COD-NEUR', 'Neurologia'],
        ['COD-URO', 'Urologia'],
        ['COD-MINT', 'Medicina Interna'],
        ['COD-PSIQ', 'Psiquiatria'],
        ['COD-NUTR', 'Nutrição'],
    ];

    public function __construct(
        private readonly InstituicaoDirectory $instituicoes,
        private readonly UserDirectory $users,
    ) {}

    public function run(): void
    {
        $catalogo = [];
        foreach (self::CATALOGO as [$codigo, $nome]) {
            $catalogo[$codigo] = Especialidade::query()->updateOrCreate(['codigo' => $codigo], ['nome' => $nome, 'activa' => true]);
        }

        $clinica = $this->instituicoes->findBySlug('clinica-sagrada-esperanca');
        if ($clinica === null) {
            return;
        }
        $unidades = $this->instituicoes->unidadesDe($clinica->id);
        $talatona = $unidades[0]->id ?? null;
        $alvalade = $unidades[1]->id ?? $talatona;

        $ofertas = [
            'COD-GERAL' => ['Triagem Central', 20, 15000],
            'COD-CARD' => ['Gabinete 102', 30, 25000],
            'COD-PEDI' => ['Gabinete 105', 30, 20000],
            'COD-GINO' => ['Gabinete 201', 30, 25000],
            'COD-ORTO' => ['Gabinete 108', 30, 25000],
            'COD-ESTO' => ['Gabinete 110', 40, 18000],
        ];
        foreach ($ofertas as $codigo => [$gabinete, $duracao, $preco]) {
            EspecialidadeInstituicao::query()->withoutGlobalScopes()->updateOrCreate(
                ['instituicao_id' => $clinica->id, 'especialidade_id' => $catalogo[$codigo]->id],
                ['gabinete' => $gabinete, 'duracao_consulta_min' => $duracao, 'preco' => $preco, 'activa' => true],
            );
        }

        $medicos = [
            ['Dr. Mateus Ndongala', 'MINSA-9421', Vinculo::Efectivo, ['COD-CARD'], $talatona, false],
            ['Dra. Nair de Oliveira', 'MINSA-8832', Vinculo::Efectivo, ['COD-PEDI'], $talatona, true],
            ['Dra. Esperança Panzo', 'MINSA-3401', Vinculo::Prestador, ['COD-GINO'], $alvalade, false],
            ['Dr. Arnaldo Cassoma', 'MINSA-4412', Vinculo::Prestador, ['COD-GERAL'], $talatona, true],
            ['Dra. Amélia Caxala', 'MINSA-5120', Vinculo::Efectivo, ['COD-PEDI', 'COD-GERAL'], $alvalade, true],
            ['Dr. Mário Afonso', 'MINSA-6033', Vinculo::Efectivo, ['COD-ORTO'], $talatona, false],
        ];
        foreach ($medicos as [$nome, $ordem, $vinculo, $codigos, $unidade, $tele]) {
            $medico = Medico::query()->withoutGlobalScopes()->updateOrCreate(
                ['instituicao_id' => $clinica->id, 'numero_ordem' => $ordem],
                ['nome' => $nome, 'vinculo' => $vinculo, 'unidade_id' => $unidade, 'aceita_teleconsulta' => $tele, 'activo' => true],
            );
            $medico->especialidades()->sync(array_map(fn ($c) => $catalogo[$c]->id, $codigos));
        }

        // Acesso de demonstração ao portal para o Dr. Mateus (vê só as suas consultas).
        $email = 'mateus.ndongala@sagradaesperanca.ao';
        if ($this->users->findByEmail($email) === null) {
            $this->users->create(new NovoUtilizadorData('Dr. Mateus Ndongala', $email, null, 'password', 'staff'));
        }
        $userId = $this->instituicoes->garantirMembro($clinica->id, 'Dr. Mateus Ndongala', $email, null, 'medico');
        Medico::query()->withoutGlobalScopes()->where('instituicao_id', $clinica->id)->where('numero_ordem', 'MINSA-9421')->update(['user_id' => $userId]);
    }
}
