<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class PositionFactory extends Factory
{
    public function definition(): array
    {
        static $counter = 1;

        return [
            'code' => 'POS' . str_pad($counter++, 3, '0', STR_PAD_LEFT),
            'name' => fake()->unique()->jobTitle(),
            'description' => fake()->text(100),
            'level' => fake()->numberBetween(1, 10),
            'salary_range_min' => fake()->randomFloat(2, 3000000, 10000000),
            'salary_range_max' => fake()->randomFloat(2, 5000000, 20000000),
        ];
    }
}
