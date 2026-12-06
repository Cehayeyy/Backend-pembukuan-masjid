<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Entity;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'entity_id' => Entity::factory(),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => UserRole::Pembaca,
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the user has the admin role.
     */
    public function admin(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => UserRole::Admin,
        ]);
    }

    /**
     * Indicate that the user has the bendahara role.
     */
    public function bendahara(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => UserRole::Bendahara,
        ]);
    }

    /**
     * Indicate that the user has the ketua role.
     */
    public function ketua(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => UserRole::Ketua,
        ]);
    }

    /**
     * Indicate that the user has the pengawas role.
     */
    public function pengawas(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => UserRole::Pengawas,
        ]);
    }

    /**
     * Indicate that the user has the pembaca role.
     */
    public function pembaca(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => UserRole::Pembaca,
        ]);
    }

    /**
     * Indicate that the user account is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes): array => [
            'email_verified_at' => null,
        ]);
    }
}
