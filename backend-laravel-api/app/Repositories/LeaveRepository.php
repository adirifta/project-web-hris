<?php

namespace App\Repositories;

use App\Interfaces\LeaveRepositoryInterface;
use App\Models\Leave;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class LeaveRepository implements LeaveRepositoryInterface
{
    public function getAll(): Collection
    {
        return Leave::with(['user', 'approver'])->orderBy('created_at', 'desc')->get();
    }

    public function getPaginated(int $perPage = 15): LengthAwarePaginator
    {
        return Leave::with(['user', 'approver'])
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);
    }

    public function getFilteredLeaves(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Leave::with(['user', 'approver']);

        // Filter by status
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        // Filter by type
        if (!empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        // Filter by date range
        if (!empty($filters['start_date']) && !empty($filters['end_date'])) {
            $startDate = Carbon::parse($filters['start_date'])->startOfDay();
            $endDate = Carbon::parse($filters['end_date'])->endOfDay();

            $query->where(function($q) use ($startDate, $endDate) {
                $q->whereBetween('start_date', [$startDate, $endDate])
                  ->orWhereBetween('end_date', [$startDate, $endDate])
                  ->orWhere(function($subQ) use ($startDate, $endDate) {
                      $subQ->where('start_date', '<=', $startDate)
                           ->where('end_date', '>=', $endDate);
                  });
            });
        } elseif (!empty($filters['start_date'])) {
            $startDate = Carbon::parse($filters['start_date'])->startOfDay();
            $query->where('start_date', '>=', $startDate);
        } elseif (!empty($filters['end_date'])) {
            $endDate = Carbon::parse($filters['end_date'])->endOfDay();
            $query->where('end_date', '<=', $endDate);
        }

        return $query->orderBy('created_at', 'desc')->paginate($perPage);
    }

    public function findById(int $id): ?Leave
    {
        return Leave::with(['user', 'approver'])->find($id);
    }

    public function create(array $data): Leave
    {
        return Leave::create($data);
    }

    public function update(int $id, array $data): bool
    {
        $leave = $this->findById($id);
        return $leave ? $leave->update($data) : false;
    }

    public function delete(int $id): bool
    {
        $leave = $this->findById($id);
        return $leave ? $leave->delete() : false;
    }

    public function getUserLeaves(int $userId): Collection
    {
        return Leave::where('user_id', $userId)
            ->with('approver')
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function getUserLeavesWithFilters(int $userId, array $filters = []): Collection
    {
        $query = Leave::where('user_id', $userId)->with('approver');

        // Filter by status
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        // Filter by type
        if (!empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        // Filter by date range
        if (!empty($filters['start_date']) && !empty($filters['end_date'])) {
            $startDate = Carbon::parse($filters['start_date'])->startOfDay();
            $endDate = Carbon::parse($filters['end_date'])->endOfDay();

            $query->where(function($q) use ($startDate, $endDate) {
                $q->whereBetween('start_date', [$startDate, $endDate])
                  ->orWhereBetween('end_date', [$startDate, $endDate])
                  ->orWhere(function($subQ) use ($startDate, $endDate) {
                      $subQ->where('start_date', '<=', $startDate)
                           ->where('end_date', '>=', $endDate);
                  });
            });
        } elseif (!empty($filters['start_date'])) {
            $startDate = Carbon::parse($filters['start_date'])->startOfDay();
            $query->where('start_date', '>=', $startDate);
        } elseif (!empty($filters['end_date'])) {
            $endDate = Carbon::parse($filters['end_date'])->endOfDay();
            $query->where('end_date', '<=', $endDate);
        }

        return $query->orderBy('created_at', 'desc')->get();
    }

    public function getPaginatedUserLeaves(int $userId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Leave::where('user_id', $userId)->with('approver');

        // Filter by status
        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        // Filter by type
        if (!empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        // Filter by date range
        if (!empty($filters['start_date']) && !empty($filters['end_date'])) {
            $startDate = Carbon::parse($filters['start_date'])->startOfDay();
            $endDate = Carbon::parse($filters['end_date'])->endOfDay();

            $query->where(function($q) use ($startDate, $endDate) {
                $q->whereBetween('start_date', [$startDate, $endDate])
                  ->orWhereBetween('end_date', [$startDate, $endDate])
                  ->orWhere(function($subQ) use ($startDate, $endDate) {
                      $subQ->where('start_date', '<=', $startDate)
                           ->where('end_date', '>=', $endDate);
                  });
            });
        } elseif (!empty($filters['start_date'])) {
            $startDate = Carbon::parse($filters['start_date'])->startOfDay();
            $query->where('start_date', '>=', $startDate);
        } elseif (!empty($filters['end_date'])) {
            $endDate = Carbon::parse($filters['end_date'])->endOfDay();
            $query->where('end_date', '<=', $endDate);
        }

        return $query->orderBy('created_at', 'desc')->paginate($perPage);
    }

    public function getPendingLeaves(): Collection
    {
        return Leave::where('status', 'pending')
            ->with('user')
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function getLeavesByStatus(string $status): Collection
    {
        return Leave::where('status', $status)
            ->with(['user', 'approver'])
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function getDepartmentLeaves(int $departmentId): Collection
    {
        return Leave::join('users', 'leaves.user_id', '=', 'users.id')
            ->where('users.department_id', $departmentId)
            ->with(['user', 'approver'])
            ->select('leaves.*')
            ->orderBy('leaves.created_at', 'desc')
            ->get();
    }
}
