<?php

namespace Database\Factories;

use App\Enums\FundRestrictionType;
use App\Models\Entity;
use App\Models\Fund;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Fund>
 */
class FundFactory extends Factory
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
            'name' => 'Dana '.fake()->unique()->words(2, true),
            'restriction_type' => FundRestrictionType::Unrestricted,
            'purpose' => fake()->sentence(),
            'deadline_date' => null,
            'cash_account_id' => null,
            'is_active' => true,
        ];
    }

    /**
     * Indicate that the fund is restricted under ISAK 335.
     */
    public function restricted(): static
    {
        return $this->state(fn (array $attributes): array => [
            'restriction_type' => FundRestrictionType::Restricted,
        ]);
    }
}
