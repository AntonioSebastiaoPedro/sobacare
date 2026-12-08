<?php

namespace Modules\Pacientes\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Pacientes\Models\Paciente;

/**
 * @extends Factory<Paciente>
 */
class PacienteFactory extends Factory
{
    protected $model = Paciente::class;

    public function definition(): array
    {
        return [
            'processo' => 'SOBA-'.fake()->unique()->numerify('9#####'),
            'nome' => fake()->name(),
            'telefone' => '+2449'.fake()->numerify('########'),
            'email' => fake()->unique()->safeEmail(),
            'sexo' => fake()->randomElement(['M', 'F']),
            'data_nascimento' => fake()->date(max: '-1 year'),
        ];
    }
}
