<?php

namespace Modules\Instituicoes\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Identidade\Contracts\DTOs\NovoUtilizadorData;
use Modules\Identidade\Contracts\UserDirectory;
use Modules\Instituicoes\Enums\EstadoInstituicao;
use Modules\Instituicoes\Enums\ModoConectividade;
use Modules\Instituicoes\Enums\PapelMembro;
use Modules\Instituicoes\Enums\Plano;
use Modules\Instituicoes\Enums\TipoInstituicao;
use Modules\Instituicoes\Models\Departamento;
use Modules\Instituicoes\Models\Instituicao;
use Modules\Instituicoes\Models\Membro;
use Modules\Instituicoes\Models\Unidade;

/** Dados de demonstração (maquetas): Clínica Sagrada Esperança e uma adesão pendente. */
class InstituicoesSeeder extends Seeder
{
    public function __construct(private readonly UserDirectory $users) {}

    public function run(): void
    {
        $clinica = Instituicao::query()->updateOrCreate(['slug' => 'clinica-sagrada-esperanca'], [
            'nome' => 'Clínica Sagrada Esperança',
            'tipo' => TipoInstituicao::Clinica,
            'nif' => '5401234567',
            'email' => 'geral@sagradaesperanca.ao',
            'telefone' => '+244222000111',
            'provincia' => 'Luanda',
            'municipio' => 'Talatona',
            'endereco' => 'Via AL-14, Edifício Soba, Talatona',
            'descricao' => 'Clínica multi-especialidade com polos em Talatona e Alvalade.',
            'plano' => Plano::Essential,
            'modo_conectividade' => ModoConectividade::Standalone,
            'estado' => EstadoInstituicao::Activa,
            'aprovada_em' => now(),
        ]);

        $talatona = $this->unidade($clinica, 'Unidade Talatona', 'Talatona', 'Via AL-14, Edifício Soba', true);
        $alvalade = $this->unidade($clinica, 'Centro de Alvalade', 'Maianga', 'Rua Comandante Gika, Alvalade', false);

        $departamentos = [
            ['Serviço de Urgência', 'Apoio Crítico & Internamento', 'Dr. Arnaldo Cassoma', $talatona],
            ['Internamento Geral', 'Apoio Crítico & Internamento', 'Dra. Nair de Oliveira', $talatona],
            ['Centro de Imagiologia', 'Diagnóstico & Exames', 'Dr. Mário Afonso', $talatona],
            ['Laboratório Clínico', 'Diagnóstico & Exames', 'Dra. Esperança Panzo', $alvalade],
            ['Consultório de Ambulatório', 'Ambulatório & Logística', 'Dr. Mateus Ndongala', $alvalade],
        ];
        foreach ($departamentos as [$nome, $categoria, $responsavel, $unidade]) {
            Departamento::query()->updateOrCreate(
                ['instituicao_id' => $clinica->id, 'nome' => $nome],
                ['categoria' => $categoria, 'responsavel' => $responsavel, 'unidade_id' => $unidade->id, 'activo' => true],
            );
        }

        $this->membro($clinica, 'Administração Sagrada Esperança', 'admin@sagradaesperanca.ao', PapelMembro::Admin, null);
        $this->membro($clinica, 'Teresa Bento', 'teresa.bento@sagradaesperanca.ao', PapelMembro::Recepcionista, $talatona);

        // Adesão pendente (aparece no separador "Pendentes" do super-admin).
        $pendente = Instituicao::query()->updateOrCreate(['slug' => 'clinica-boa-vida-kilamba'], [
            'nome' => 'Clínica Boa Vida - Kilamba',
            'tipo' => TipoInstituicao::Clinica,
            'email' => 'geral@boavida.ao',
            'telefone' => '+244222333444',
            'provincia' => 'Luanda',
            'municipio' => 'Kilamba Kiaxi',
            'endereco' => 'Centralidade do Kilamba, Bloco Q',
            'plano' => Plano::Start,
            'modo_conectividade' => ModoConectividade::Standalone,
            'estado' => EstadoInstituicao::Pendente,
        ]);
        $this->unidade($pendente, 'Sede', 'Kilamba Kiaxi', 'Centralidade do Kilamba, Bloco Q', true);
        $this->membro($pendente, 'Responsável Boa Vida', 'admin@boavida.ao', PapelMembro::Admin, null);
    }

    private function unidade(Instituicao $instituicao, string $nome, string $municipio, string $endereco, bool $principal): Unidade
    {
        return Unidade::query()->withoutGlobalScopes()->updateOrCreate(
            ['instituicao_id' => $instituicao->id, 'nome' => $nome],
            ['provincia' => 'Luanda', 'municipio' => $municipio, 'endereco' => $endereco, 'principal' => $principal, 'activa' => true],
        );
    }

    private function membro(Instituicao $instituicao, string $nome, string $email, PapelMembro $papel, ?Unidade $unidade): void
    {
        $user = $this->users->findByEmail($email)
            ?? $this->users->create(new NovoUtilizadorData($nome, $email, null, 'password', 'staff'));

        Membro::query()->withoutGlobalScopes()->updateOrCreate(
            ['instituicao_id' => $instituicao->id, 'user_id' => $user->id],
            ['papel' => $papel, 'unidade_id' => $unidade?->id, 'activo' => true],
        );
    }
}
