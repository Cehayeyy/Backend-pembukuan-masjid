<?php

namespace Database\Factories;

use App\Models\AuditLog;
use App\Models\Entity;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AuditLog>
 */
class AuditLogFactory extends Factory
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
            'user_id' => fn (array $attributes): int => User::factory()->bendahara()->create([
                'entity_id' => $attributes['entity_id'],
            ])->id,
            'action' => 'created',
            'table_name' => 'transactions',
            'record_id' => 1,
            'old_values' => null,
            'new_values' => ['amount' => 100000],
        ];
    }
}
