<?php

namespace App\Repositories;

use App\Interfaces\PayrollRepositoryInterface;
use App\Models\Payroll;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class PayrollRepository implements PayrollRepositoryInterface
{
    public function getAll(): Collection
    {
        return Payroll::with(['user', 'approver'])->orderBy('created_at', 'desc')->get();
    }

    public function getPaginated(int $perPage = 15): LengthAwarePaginator
    {
        return Payroll::with(['user', 'approver'])
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);
    }

    public function findById(int $id): ?Payroll
    {
        return Payroll::with(['user', 'approver'])->find($id);
    }

    public function create(array $data): Payroll
    {
        return Payroll::create($data);
    }

    public function update(int $id, array $data): bool
    {
        $payroll = $this->findById($id);
        return $payroll ? $payroll->update($data) : false;
    }

    public function delete(int $id): bool
    {
        $payroll = $this->findById($id);
        return $payroll ? $payroll->delete() : false;
    }

    public function getUserPayrolls(int $userId): Collection
    {
        return Payroll::where('user_id', $userId)
            ->with('approver')
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function getPayrollsByStatus(string $status): Collection
    {
        return Payroll::where('status', $status)
            ->with(['user', 'approver'])
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function getPayrollsByPeriod(string $month): Collection
    {
        return Payroll::whereRaw("DATE_FORMAT(period_start, '%Y-%m') = ?", [$month])
            ->orWhereRaw("DATE_FORMAT(period_end, '%Y-%m') = ?", [$month])
            ->with(['user', 'approver'])
            ->orderBy('period_start', 'desc')
            ->get();
    }

    public function generatePayrollNumber(): string
    {
        $prefix = 'PAY';
        $date = date('ym');
        $lastPayroll = Payroll::where('payroll_number', 'like', "{$prefix}{$date}%")
            ->orderBy('payroll_number', 'desc')
            ->first();

        if ($lastPayroll) {
            $lastNumber = intval(substr($lastPayroll->payroll_number, -4));
            $newNumber = str_pad($lastNumber + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $newNumber = '0001';
        }

        return "{$prefix}{$date}{$newNumber}";
    }

    public function getUserPayrollsWithFilters(int $userId, array $filters = []): Collection
    {
        $query = Payroll::where('user_id', $userId);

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

        if (isset($filters['sort_by'])) {
            $direction = isset($filters['sort_direction']) ? $filters['sort_direction'] : 'desc';
            $query->orderBy($filters['sort_by'], $direction);
        } else {
            $query->orderBy('period_start', 'desc');
        }

        return $query->get();
    }
}
