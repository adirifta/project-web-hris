<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Department;
use App\Models\Position;
use App\Models\Employee;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Create Departments
        $departments = [
            ['code' => 'IT', 'name' => 'Information Technology'],
            ['code' => 'HRD', 'name' => 'Human Resources Development'],
            ['code' => 'FIN', 'name' => 'Finance'],
            ['code' => 'MKT', 'name' => 'Marketing'],
            ['code' => 'OPS', 'name' => 'Operations'],
        ];

        foreach ($departments as $dept) {
            Department::create($dept);
        }

        // Create Positions
        $positions = [
            ['code' => 'MNG', 'name' => 'Manager', 'level' => 5],
            ['code' => 'SPV', 'name' => 'Supervisor', 'level' => 4],
            ['code' => 'SPC', 'name' => 'Specialist', 'level' => 3],
            ['code' => 'STF', 'name' => 'Staff', 'level' => 2],
            ['code' => 'ASO', 'name' => 'Associate', 'level' => 1],
        ];

        foreach ($positions as $pos) {
            Position::create($pos);
        }

        // Create Super Admin
        $superadmin = User::create([
            'name' => 'Super Admin',
            'email' => 'superadmin@hris.com',
            'password' => Hash::make('password123'),
            'role' => 'superadmin',
            'department_id' => 1,
            'position_id' => 1,
            'phone' => '081234567890',
            'join_date' => now(),
            'is_active' => true,
        ]);

        Employee::create([
            'employee_number' => 'EMP001',
            'user_id' => $superadmin->id,
            'nik' => '1234567890123456',
            'date_of_birth' => '1990-01-01',
            'place_of_birth' => 'Jakarta',
            'gender' => 'male',
            'marital_status' => 'single',
            'blood_type' => 'O',
            'religion' => 'Islam',
            'emergency_contact' => '081234567891',
            'bank_account_number' => '1234567890',
            'bank_name' => 'BCA',
        ]);

        // Create HR Manager
        $hr = User::create([
            'name' => 'HR Manager',
            'email' => 'hr@hris.com',
            'password' => Hash::make('password123'),
            'role' => 'hr',
            'department_id' => 2,
            'position_id' => 2,
            'phone' => '081234567891',
            'join_date' => now(),
            'is_active' => true,
        ]);

        Employee::create([
            'employee_number' => 'EMP002',
            'user_id' => $hr->id,
            'nik' => '1234567890123457',
            'date_of_birth' => '1991-02-02',
            'place_of_birth' => 'Bandung',
            'gender' => 'female',
            'marital_status' => 'married',
            'blood_type' => 'A',
            'religion' => 'Islam',
            'emergency_contact' => '081234567892',
            'bank_account_number' => '1234567891',
            'bank_name' => 'Mandiri',
        ]);

        // Create Finance Staff
        $finance = User::create([
            'name' => 'Finance Staff',
            'email' => 'finance@hris.com',
            'password' => Hash::make('password123'),
            'role' => 'finance',
            'department_id' => 3,
            'position_id' => 4,
            'phone' => '081234567892',
            'join_date' => now(),
            'is_active' => true,
        ]);

        Employee::create([
            'employee_number' => 'EMP003',
            'user_id' => $finance->id,
            'nik' => '1234567890123458',
            'date_of_birth' => '1992-03-03',
            'place_of_birth' => 'Surabaya',
            'gender' => 'male',
            'marital_status' => 'single',
            'blood_type' => 'B',
            'religion' => 'Christian',
            'emergency_contact' => '081234567893',
            'bank_account_number' => '1234567892',
            'bank_name' => 'BNI',
        ]);

        // Create Workers
        $workers = [
            [
                'name' => 'John Doe',
                'email' => 'john@hris.com',
                'department_id' => 1,
                'position_id' => 5,
                'employee_number' => 'EMP004',
                'nik' => '1234567890123459',
            ],
            [
                'name' => 'Jane Smith',
                'email' => 'jane@hris.com',
                'department_id' => 4,
                'position_id' => 4,
                'employee_number' => 'EMP005',
                'nik' => '1234567890123460',
            ],
            [
                'name' => 'Robert Brown',
                'email' => 'robert@hris.com',
                'department_id' => 5,
                'position_id' => 3,
                'employee_number' => 'EMP006',
                'nik' => '1234567890123461',
            ],
        ];

        foreach ($workers as $index => $worker) {
            $user = User::create([
                'name' => $worker['name'],
                'email' => $worker['email'],
                'password' => Hash::make('password123'),
                'role' => 'worker',
                'department_id' => $worker['department_id'],
                'position_id' => $worker['position_id'],
                'phone' => '08123456789' . ($index + 4),
                'join_date' => now()->subMonths(rand(1, 12)),
                'salary' => rand(3000000, 10000000),
                'is_active' => true,
            ]);

            Employee::create([
                'employee_number' => $worker['employee_number'],
                'user_id' => $user->id,
                'nik' => $worker['nik'],
                'date_of_birth' => now()->subYears(rand(25, 40))->format('Y-m-d'),
                'place_of_birth' => ['Jakarta', 'Bandung', 'Surabaya', 'Medan', 'Makassar'][rand(0, 4)],
                'gender' => rand(0, 1) ? 'male' : 'female',
                'marital_status' => ['single', 'married', 'divorced'][rand(0, 2)],
                'blood_type' => ['A', 'B', 'AB', 'O'][rand(0, 3)],
                'religion' => ['Islam', 'Christian', 'Catholic', 'Hindu', 'Buddha'][rand(0, 4)],
                'emergency_contact' => '08123456789' . ($index + 10),
                'bank_account_number' => '123456789' . ($index + 3),
                'bank_name' => ['BCA', 'Mandiri', 'BNI', 'BRI'][rand(0, 3)],
            ]);
        }

        $this->call(PayrollSeeder::class);
    }
}
