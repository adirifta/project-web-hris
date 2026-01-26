<?php

namespace Database\Seeders;

use App\Models\Payroll;
use App\Models\User;
use Illuminate\Database\Seeder;

class PayrollSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::where('role', 'worker')->get();

        foreach ($users as $user) {
            // Buat payroll untuk 3 bulan terakhir
            for ($i = 1; $i <= 3; $i++) {
                $periodStart = now()->subMonths($i)->startOfMonth();
                $periodEnd = now()->subMonths($i)->endOfMonth();

                $basicSalary = $user->salary ?? 5000000;
                $allowances = $this->calculateAllowances($user);
                $overtimePay = rand(0, 500000);
                $tax = $this->calculateTax($basicSalary + $allowances);
                $insurance = $this->calculateInsurance($basicSalary);
                $netSalary = $basicSalary + $allowances + $overtimePay - $tax - $insurance;

                $statuses = ['draft', 'pending', 'approved', 'paid'];
                $status = $statuses[array_rand($statuses)];

                Payroll::create([
                    'user_id' => $user->id,
                    'payroll_number' => sprintf(
                        'PAY-%s-%04d',
                        $periodStart->format('Ym'),
                        $user->id
                    ),
                    'period_start' => $periodStart,
                    'period_end' => $periodEnd,
                    'basic_salary' => $basicSalary,
                    'allowances' => $allowances,
                    'deductions' => 0,
                    'overtime_pay' => $overtimePay,
                    'bonus' => rand(0, 1000000),
                    'tax' => $tax,
                    'insurance' => $insurance,
                    'net_salary' => $netSalary,
                    'status' => $status,
                    'payment_date' => $status === 'paid' ? $periodEnd->copy()->addDays(5) : null,
                    'notes' => 'Payroll untuk periode ' . $periodStart->format('F Y'),
                ]);
            }
        }
    }

    private function calculateAllowances($user): float
    {
        $positionAllowances = [
            'Manager' => 2000000,
            'Supervisor' => 1000000,
            'Staff' => 500000,
            'Associate' => 300000,
        ];

        if ($user->position && isset($positionAllowances[$user->position->name])) {
            return $positionAllowances[$user->position->name];
        }

        return 300000;
    }

    private function calculateTax(float $salary): float
    {
        if ($salary <= 5000000) {
            return 0;
        } elseif ($salary <= 10000000) {
            return $salary * 0.05;
        } else {
            return $salary * 0.1;
        }
    }

    private function calculateInsurance(float $salary): float
    {
        return $salary * 0.01;
    }
}
