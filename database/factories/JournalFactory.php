<?php

namespace Database\Factories;

use App\Enums\JournalType;
use App\Models\Entity;
use App\Models\Journal;
use App\Models\Period;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Journal>
 */
class JournalFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'entity_id' => Entity::factory(),
            'period_id' => fn (array $attributes): int => Period::factory()->create([
                'entity_id' => $attributes['entity_id'],
            ])->id,
            'transaction_id' => null,
            'journal_number' => strtoupper(fake()->unique()->bothify('JRN-####-???')),
            'journal_date' => fake()->date(),
            'type' => JournalType::Auto,
            'description' => fake()->sentence(),
            'is_reversed' => false,
            'reversed_journal_id' => null,
            'created_by' => fn (array $attributes): int => User::factory()->bendahara()->create([
                'entity_id' => $attributes['entity_id'],
            ])->id,
        ];
    }
}
