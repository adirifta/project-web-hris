<?php

namespace App\Interfaces;

use App\Models\Reimbursement;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface ReimbursementRepositoryInterface
{
    public function getAll(): Collection;
    public function getPaginated(int $perPage = 15): LengthAwarePaginator;
    public function findById(int $id): ?Reimbursement;
    public function create(array $data): Reimbursement;
    public function update(int $id, array $data): bool;
    public function delete(int $id): bool;
    public function getUserReimbursements(int $userId): Collection;
    public function getUserReimbursementsWithFilters(int $userId, array $filters = []): Collection;
    public function getPaginatedUserReimbursements(int $userId, array $filters = [], int $perPage = 15): LengthAwarePaginator;
    public function getPendingReimbursements(): Collection;
    public function getReimbursementsByStatus(string $status): Collection;
    public function updateReceipt(int $id, string $path): bool;
    public function getFilteredReimbursements(array $filters = [], int $perPage = 15): LengthAwarePaginator;
}
