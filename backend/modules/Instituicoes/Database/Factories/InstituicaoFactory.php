<?php

namespace Modules\Instituicoes\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Modules\Instituicoes\Enums\EstadoInstituicao;
use Modules\Instituicoes\Enums\ModoConectividade;
use Modules\Instituicoes\Enums\Plano;
use Modules\Instituicoes\Enums\TipoInstituicao;
use Modules\Instituicoes\Models\Instituicao;

/**
 * @extends Factory<Instituicao>
 */
class InstituicaoFactory extends Factory
{
    protected $model = Instituicao::class;

    public function definition(): array
    {
        $nome = 'Clínica '.fake()->unique()->lastName();

        return [
            'nome' => $nome,
            'slug' => Str::slug($nome).'-'.Str::lower(Str::random(4)),
            'tipo' => TipoInstituicao::Clinica,
            'email' => fake()->companyEmail(),
            'telefone' => '+2442'.fake()->numerify('########'),
            'provincia' => 'Luanda',
            'municipio' => 'Talatona',
            'endereco' => fake()->streetAddress(),
            'plano' => Plano::Essential,
            'modo_conectividade' => ModoConectividade::Standalone,
            'estado' => EstadoInstituicao::Activa,
            'aprovada_em' => now(),
        ];
    }

    public function pendente(): static
    {
        return $this->state(['estado' => EstadoInstituicao::Pendente, 'aprovada_em' => null]);
    }

    public function suspensa(): static
    {
        return $this->state(['estado' => EstadoInstituicao::Suspensa]);
    }
}
