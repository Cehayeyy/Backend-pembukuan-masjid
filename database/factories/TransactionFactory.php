<?php

namespace Database\Factories;

use App\Enums\FunctionTag;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\Entity;
use App\Models\Fund;
use App\Models\Period;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Transaction>
 */
class TransactionFactory extends Factory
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
            'transaction_date' => fake()->date(),
            'reference_number' => strtoupper(fake()->unique()->bothify('TRX-####-???')),
            'type' => TransactionType::Receipt,
            'fund_id' => fn (array $attributes): int => Fund::factory()->create([
                'entity_id' => $attributes['entity_id'],
            ])->id,
            'party_id' => null,
            'source_account_id' => null,
            'destination_account_id' => null,
            'expense_account_id' => null,
            'function_tag' => FunctionTag::None,
            'amount' => 100000,
            'description' => fake()->sentence(),
            'attachment_path' => null,
            'status' => TransactionStatus::Draft,
            'created_by' => fn (array $attributes): int => User::factory()->bendahara()->create([
                'entity_id' => $attributes['entity_id'],
            ])->id,
            'approved_by' => null,
        ];
    }
}
