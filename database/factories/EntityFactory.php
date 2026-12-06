<?php

namespace Database\Factories;

use App\Models\Entity;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Entity>
 */
class EntityFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Masjid '.fake()->unique()->words(2, true),
            'address' => fake()->address(),
            'phone' => fake()->numerify('08##########'),
            'fiscal_year' => 2026,
            'accounting_policy_notes' => [
                'basis' => 'Akrual (ISAK 335)',
                'currency' => 'IDR',
                'rounding' => 'Rupiah bulat tanpa desimal',
            ],
        ];
    }
}
