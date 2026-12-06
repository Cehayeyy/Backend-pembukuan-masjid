<?php

namespace Database\Factories;

use App\Enums\PeriodStatus;
use App\Models\Entity;
use App\Models\Period;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Period>
 */
class PeriodFactory extends Factory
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
            'year' => 2026,
            'month' => fake()->numberBetween(1, 12),
            'status' => PeriodStatus::Open,
            'closed_at' => null,
            'closed_by' => null,
        ];
    }

    /**
     * Indicate that the period is closed.
     */
    public function closed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => PeriodStatus::Closed,
            'closed_at' => now(),
        ]);
    }
}
