<?php

namespace App\Services;

use App\Interfaces\PayrollRepositoryInterface;
use App\Models\Payroll;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class PayrollService
{
    public function __construct(
        private PayrollRepositoryInterface $payrollRepository
    ) {}

    public function getAllPayrolls(array $filters = [])
    {
        $query = Payroll::with(['user', 'approver']);

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['month'])) {
            $query->whereRaw("DATE_FORMAT(period_start, '%Y-%m') = ?", [$filters['month']]);
        }

        if (isset($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }

        return $query->orderBy('created_at', 'desc')->paginate(15);
    }

    public function getPayrollById(int $id): ?Payroll
    {
        return $this->payrollRepository->findById($id);
    }

    /**
     * @throws ValidationException
     */
    public function createPayroll(array $data): Payroll
    {
        $validator = Validator::make($data, [
            'user_id' => 'required|exists:users,id',
            'period_start' => 'required|date',
            'period_end' => 'required|date|after_or_equal:period_start',
            'basic_salary' => 'required|numeric|min:0',
            'allowances' => 'nullable|numeric|min:0',
            'deductions' => 'nullable|numeric|min:0',
            'overtime_pay' => 'nullable|numeric|min:0',
            'bonus' => 'nullable|numeric|min:0',
            'tax' => 'nullable|numeric|min:0',
            'insurance' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        // Generate payroll number
        $payrollNumber = $this->payrollRepository->generatePayrollNumber();

        // Calculate net salary
        $netSalary = $this->calculateNetSalary($data);

        $payrollData = [
            'payroll_number' => $payrollNumber,
            'user_id' => $data['user_id'],
            'period_start' => $data['period_start'],
            'period_end' => $data['period_end'],
            'basic_salary' => $data['basic_salary'],
            'allowances' => $data['allowances'] ?? 0,
            'deductions' => $data['deductions'] ?? 0,
            'overtime_pay' => $data['overtime_pay'] ?? 0,
            'bonus' => $data['bonus'] ?? 0,
            'tax' => $data['tax'] ?? 0,
            'insurance' => $data['insurance'] ?? 0,
            'net_salary' => $netSalary,
            'status' => 'draft',
            'notes' => $data['notes'] ?? null,
        ];

        return $this->payrollRepository->create($payrollData);
    }

    /**
     * @throws ValidationException
     */
    public function updatePayroll(int $id, array $data): bool
    {
        $validator = Validator::make($data, [
            'basic_salary' => 'sometimes|numeric|min:0',
            'allowances' => 'nullable|numeric|min:0',
            'deductions' => 'nullable|numeric|min:0',
            'overtime_pay' => 'nullable|numeric|min:0',
            'bonus' => 'nullable|numeric|min:0',
            'tax' => 'nullable|numeric|min:0',
            'insurance' => 'nullable|numeric|min:0',
            'status' => 'sometimes|in:draft,pending,approved,paid,cancelled',
            'payment_date' => 'nullable|date',
            'notes' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        // Jika ada perubahan komponen gaji, hitung ulang net salary
        if (isset($data['basic_salary']) || isset($data['allowances']) || isset($data['deductions']) ||
            isset($data['overtime_pay']) || isset($data['bonus']) || isset($data['tax']) || isset($data['insurance'])) {

            $payroll = $this->getPayrollById($id);
            if ($payroll) {
                $newData = array_merge($payroll->toArray(), $data);
                $data['net_salary'] = $this->calculateNetSalary($newData);
            }
        }

        return $this->payrollRepository->update($id, $data);
    }

    public function deletePayroll(int $id): bool
    {
        return $this->payrollRepository->delete($id);
    }

    public function getUserPayrolls(int $userId, array $filters = [])
    {
        return $this->payrollRepository->getUserPayrollsWithFilters($userId, $filters);
    }

    public function getUserPayrollsPaginated(int $userId, array $filters = [], int $perPage = 15)
    {
        $query = Payroll::where('user_id', $userId);

        // Apply filters
        if (isset($filters['month'])) {
            $month = $filters['month'];
            $query->where(function($q) use ($month) {
                $q->whereRaw("DATE_FORMAT(period_start, '%Y-%m') = ?", [$month])
                ->orWhereRaw("DATE_FORMAT(period_end, '%Y-%m') = ?", [$month]);
            });
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['year'])) {
            $query->whereYear('period_start', $filters['year']);
        }

        if (isset($filters['payroll_number'])) {
            $query->where('payroll_number', 'like', "%{$filters['payroll_number']}%");
        }

        if (isset($filters['period_start'])) {
            $query->whereDate('period_start', '>=', $filters['period_start']);
        }

        if (isset($filters['period_end'])) {
            $query->whereDate('period_end', '<=', $filters['period_end']);
        }

        // Sorting
        $sortBy = $filters['sort_by'] ?? 'period_start';
        $sortDirection = $filters['sort_direction'] ?? 'desc';
        $query->orderBy($sortBy, $sortDirection);

        return $query->paginate($perPage);
    }

    public function approvePayroll(int $id, User $approver): bool
    {
        return $this->payrollRepository->update($id, [
            'status' => 'approved',
            'approved_by' => $approver->id,
            'approved_at' => now(),
        ]);
    }

    public function markAsPaid(int $id, string $paymentDate = null): bool
    {
        $data = [
            'status' => 'paid',
            'payment_date' => $paymentDate ?: date('Y-m-d'),
        ];

        return $this->payrollRepository->update($id, $data);
    }

    public function generatePayrollForUser(User $user, array $period): Payroll
    {
        // Hitung overtime dari attendance
        $overtimeMinutes = $this->calculateUserOvertime($user->id, $period);
        $overtimePay = ($overtimeMinutes / 60) * ($user->salary / 173); // 173 jam kerja per bulan

        // Hitung allowances berdasarkan posisi/department
        $allowances = $this->calculateAllowances($user);

        $payrollData = [
            'user_id' => $user->id,
            'period_start' => $period['start'],
            'period_end' => $period['end'],
            'basic_salary' => $user->salary,
            'allowances' => $allowances,
            'overtime_pay' => $overtimePay,
            'tax' => $this->calculateTax($user->salary + $allowances),
            'insurance' => $this->calculateInsurance($user->salary),
        ];

        return $this->createPayroll($payrollData);
    }

    private function calculateNetSalary(array $data): float
    {
        $totalIncome = $data['basic_salary']
            + ($data['allowances'] ?? 0)
            + ($data['overtime_pay'] ?? 0)
            + ($data['bonus'] ?? 0);

        $totalDeductions = ($data['deductions'] ?? 0)
            + ($data['tax'] ?? 0)
            + ($data['insurance'] ?? 0);

        return $totalIncome - $totalDeductions;
    }

    private function calculateUserOvertime(int $userId, array $period): int
    {
        // Hitung total overtime minutes dari attendance
        return \App\Models\Attendance::where('user_id', $userId)
            ->whereBetween('date', [$period['start'], $period['end']])
            ->sum('overtime_minutes');
    }

    private function calculateAllowances(User $user): float
    {
        // Allowances berdasarkan posisi
        $positionAllowances = [
            'Manager' => 2000000,
            'Supervisor' => 1000000,
            'Staff' => 500000,
            'Associate' => 300000,
        ];

        $allowance = 0;
        if ($user->position && isset($positionAllowances[$user->position->name])) {
            $allowance = $positionAllowances[$user->position->name];
        }

        return $allowance;
    }

    private function calculateTax(float $salary): float
    {
        // PPh 21 sederhana
        if ($salary <= 5000000) {
            return 0; // Tidak kena pajak
        } elseif ($salary <= 10000000) {
            return $salary * 0.05;
        } else {
            return $salary * 0.1;
        }
    }

    private function calculateInsurance(float $salary): float
    {
        // BPJS 1% dari gaji
        return $salary * 0.01;
    }

    public function getPayrollSummary(string $month = null): array
    {
        $targetMonth = $month ?: date('Y-m');

        $payrolls = $this->payrollRepository->getPayrollsByPeriod($targetMonth);

        $totalPayrolls = $payrolls->count();
        $totalNetSalary = $payrolls->sum('net_salary');
        $totalTax = $payrolls->sum('tax');
        $totalInsurance = $payrolls->sum('insurance');

        $statusCounts = [
            'draft' => $payrolls->where('status', 'draft')->count(),
            'pending' => $payrolls->where('status', 'pending')->count(),
            'approved' => $payrolls->where('status', 'approved')->count(),
            'paid' => $payrolls->where('status', 'paid')->count(),
            'cancelled' => $payrolls->where('status', 'cancelled')->count(),
        ];

        return [
            'total_payrolls' => $totalPayrolls,
            'total_net_salary' => $totalNetSalary,
            'total_tax' => $totalTax,
            'total_insurance' => $totalInsurance,
            'status_counts' => $statusCounts,
            'payrolls' => $payrolls,
        ];
    }
}
