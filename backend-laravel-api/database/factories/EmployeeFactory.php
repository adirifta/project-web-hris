<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class EmployeeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'employee_number' => 'EMP' . $this->faker->unique()->numberBetween(1000, 9999),
            'nik' => $this->faker->numerify('################'),
            'date_of_birth' => $this->faker->date(),
            'place_of_birth' => $this->faker->city(),
            'gender' => $this->faker->randomElement(['male', 'female']),
            'marital_status' => $this->faker->randomElement(['single', 'married', 'divorced', 'widowed']),
            'blood_type' => $this->faker->randomElement(['A', 'B', 'AB', 'O']),
            'religion' => $this->faker->randomElement(['Islam', 'Christian', 'Catholic', 'Hindu', 'Buddha']),
            'emergency_contact' => $this->faker->phoneNumber(),
            'bank_account_number' => $this->faker->bankAccountNumber(),
            'bank_name' => $this->faker->randomElement(['BCA', 'Mandiri', 'BNI', 'BRI']),
        ];
    }
}
