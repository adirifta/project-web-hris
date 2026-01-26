<?php

namespace Database\Factories;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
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
            'name' => $this->faker->name(),
            'email' => $this->faker->unique()->safeEmail(),
            'password' => Hash::make('password123'),
            'role' => $this->faker->randomElement([
                UserRole::WORKER->value,
                UserRole::HR->value,
                UserRole::FINANCE->value,
                UserRole::SUPERADMIN->value,
            ]),
            'phone' => $this->faker->phoneNumber(),
            'address' => $this->faker->address(),
            'join_date' => $this->faker->date(),
            'salary' => $this->faker->numberBetween(3000000, 15000000),
            'is_active' => true,
        ];
    }

    public function superadmin(): static
    {
        return $this->state([
            'role' => UserRole::SUPERADMIN,
        ]);
    }

    public function hr(): static
    {
        return $this->state([
            'role' => UserRole::HR,
        ]);
    }

    public function finance(): static
    {
        return $this->state([
            'role' => UserRole::FINANCE,
        ]);
    }

    public function worker(): static
    {
        return $this->state([
            'role' => UserRole::WORKER,
        ]);
    }

    public function inactive(): static
    {
        return $this->state([
            'is_active' => false,
        ]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
