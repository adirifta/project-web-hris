<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Carbon\Carbon;

class AttendanceFactory extends Factory
{
    public function definition(): array
    {
        $date = $this->faker->dateTimeBetween('-1 month', 'now');
        $checkIn = Carbon::parse($date)->setTime(8, 0, 0);
        $checkOut = $checkIn->copy()->addHours(8);

        return [
            'date' => $date->format('Y-m-d'),
            'check_in' => $checkIn->format('H:i:s'),
            'check_out' => $checkOut->format('H:i:s'),
            'status' => $this->faker->randomElement(['present', 'late', 'absent', 'leave']),
            'late_minutes' => $this->faker->numberBetween(0, 60),
            'overtime_minutes' => $this->faker->numberBetween(0, 120),
            'notes' => $this->faker->optional()->sentence(),
        ];
    }
}
