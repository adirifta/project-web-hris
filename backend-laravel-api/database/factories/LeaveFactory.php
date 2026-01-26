<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Leave;
use App\Models\User;
use Carbon\Carbon;

class LeaveFactory extends Factory
{
    protected $model = Leave::class;

    public function definition(): array
    {
        $startDate = fake()->dateTimeBetween('-1 year', '+1 year');
        $endDate = fake()->dateTimeBetween(
            clone $startDate,
            (clone $startDate)->modify('+30 days')
        );

        $start = Carbon::instance($startDate);
        $end = Carbon::instance($endDate);
        $totalDays = $end->diffInDays($start) + 1;

        return [
            'user_id' => User::factory(),
            'type' => fake()->randomElement(['annual', 'sick', 'personal', 'maternity', 'paternity']),
            'start_date' => $start,
            'end_date' => $end,
            'total_days' => $totalDays,
            'reason' => fake()->text(200),
            'status' => 'pending',
            'approved_by' => null,
            'approved_at' => null,
            'rejection_reason' => null,
        ];
    }
}
