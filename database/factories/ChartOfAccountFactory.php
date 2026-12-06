<?php

namespace Database\Factories;

use App\Enums\AccountGroupType;
use App\Enums\CashFlowCategory;
use App\Enums\NormalBalance;
use App\Enums\RestrictionClass;
use App\Models\ChartOfAccount;
use App\Models\Entity;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChartOfAccount>
 */
class ChartOfAccountFactory extends Factory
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
            'code' => fake()->unique()->numerify('9-###'),
            'name' => fake()->words(2, true),
            'group_type' => AccountGroupType::Asset,
            'normal_balance' => function (array $attributes): NormalBalance {
                $groupType = $attributes['group_type'] instanceof AccountGroupType
                    ? $attributes['group_type']
                    : AccountGroupType::from($attributes['group_type']);

                return $groupType->defaultNormalBalance();
            },
            'restriction_class' => RestrictionClass::FollowFund,
            'cash_flow_category' => CashFlowCategory::Operating,
            'is_system_default' => false,
            'is_active' => true,
        ];
    }

    /**
     * Indicate that the account is a system default account.
     */
    public function systemDefault(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_system_default' => true,
        ]);
    }
}
