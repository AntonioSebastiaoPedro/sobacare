<?php

namespace Modules\Instituicoes\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Instituicoes\Models\Instituicao;
use Modules\Instituicoes\Models\Unidade;

/**
 * @extends Factory<Unidade>
 */
class UnidadeFactory extends Factory
{
    protected $model = Unidade::class;

    public function definition(): array
    {
        return [
            'instituicao_id' => Instituicao::factory(),
            'nome' => 'Polo '.fake()->city(),
            'provincia' => 'Luanda',
            'municipio' => 'Talatona',
            'endereco' => fake()->streetAddress(),
            'principal' => false,
            'activa' => true,
        ];
    }
}
