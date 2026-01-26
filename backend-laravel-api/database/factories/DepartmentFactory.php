<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Department;
use App\Models\User;

class DepartmentFactory extends Factory
{
    protected $model = Department::class;

    public function definition(): array
    {
        static $counter = 1;

        return [
            'code' => 'DEPT' . str_pad($counter++, 3, '0', STR_PAD_LEFT), // Pastikan unique
            'name' => fake()->unique()->company(),
            'description' => fake()->text(100),
            'manager_id' => User::factory(),
        ];
    }
}
