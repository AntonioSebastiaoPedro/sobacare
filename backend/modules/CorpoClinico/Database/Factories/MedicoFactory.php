<?php

namespace Modules\CorpoClinico\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Modules\CorpoClinico\Enums\Vinculo;
use Modules\CorpoClinico\Models\Medico;

/**
 * @extends Factory<Medico>
 */
class MedicoFactory extends Factory
{
    protected $model = Medico::class;

    /** instituicao_id é obrigatório: Medico::factory()->create(['instituicao_id' => …]). */
    public function definition(): array
    {
        return [
            'nome' => 'Dr. '.fake()->firstName().' '.fake()->lastName(),
            'numero_ordem' => 'MINSA-'.fake()->unique()->numerify('####'),
            'vinculo' => Vinculo::Efectivo,
            'email' => Str::lower(fake()->unique()->userName()).'@clinica.ao',
            'aceita_teleconsulta' => false,
            'activo' => true,
        ];
    }
}
