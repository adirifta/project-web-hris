<?php

namespace App\Interfaces;

use App\Models\Payroll;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface PayrollRepositoryInterface
{
    public function getAll(): Collection;
    public function getPaginated(int $perPage = 15): LengthAwarePaginator;
    public function findById(int $id): ?Payroll;
    public function create(array $data): Payroll;
    public function update(int $id, array $data): bool;
    public function delete(int $id): bool;
    public function getUserPayrolls(int $userId): Collection;
    public function getPayrollsByStatus(string $status): Collection;
    public function getPayrollsByPeriod(string $month): Collection;
    public function generatePayrollNumber(): string;
    public function getUserPayrollsWithFilters(int $userId, array $filters = []): Collection;
}
