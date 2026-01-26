<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Reimbursement;
use App\Models\User;

class ReimbursementFactory extends Factory
{
    protected $model = Reimbursement::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'type' => fake()->randomElement(['transportation', 'meal', 'accommodation', 'medical', 'other']),
            'date' => fake()->dateTimeBetween('-6 months', 'now'), // Pastikan ini ada
            'amount' => fake()->randomFloat(2, 10000, 1000000),
            'description' => fake()->text(100),
            'receipt_path' => 'receipts/' . fake()->uuid() . '.jpg',
            'status' => 'pending',
            'approved_by' => null,
            'approved_at' => null,
            'rejection_reason' => null,
            'paid_at' => null,
        ];
    }
}
