<?php

namespace Database\Factories;

use App\Enums\FunctionTag;
use App\Models\ChartOfAccount;
use App\Models\Fund;
use App\Models\Journal;
use App\Models\JournalDetail;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JournalDetail>
 */
class JournalDetailFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'journal_id' => Journal::factory(),
            'account_id' => ChartOfAccount::factory(),
            'fund_id' => Fund::factory(),
            'function_tag' => FunctionTag::None,
            'debit' => 100000,
            'credit' => 0,
            'memo' => fake()->optional()->sentence(),
        ];
    }
}
