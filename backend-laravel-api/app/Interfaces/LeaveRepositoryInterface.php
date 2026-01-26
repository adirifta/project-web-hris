<?php

namespace App\Interfaces;

use App\Models\Leave;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface LeaveRepositoryInterface
{
    public function getAll(): Collection;
    public function getPaginated(int $perPage = 15): LengthAwarePaginator;
    public function findById(int $id): ?Leave;
    public function create(array $data): Leave;
    public function update(int $id, array $data): bool;
    public function delete(int $id): bool;
    public function getUserLeaves(int $userId): Collection;
    public function getUserLeavesWithFilters(int $userId, array $filters = []): Collection;
    public function getPaginatedUserLeaves(int $userId, array $filters = [], int $perPage = 15): LengthAwarePaginator;
    public function getPendingLeaves(): Collection;
    public function getLeavesByStatus(string $status): Collection;
    public function getDepartmentLeaves(int $departmentId): Collection;
    public function getFilteredLeaves(array $filters = [], int $perPage = 15): LengthAwarePaginator;
}
