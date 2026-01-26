<?php

namespace App\Repositories;

use App\Interfaces\ReimbursementRepositoryInterface;
use App\Models\Reimbursement;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class ReimbursementRepository implements ReimbursementRepositoryInterface
{
    public function getAll(): Collection
    {
        return Reimbursement::with(['user', 'approver'])->orderBy('created_at', 'desc')->get();
    }

    public function getPaginated(int $perPage = 15): LengthAwarePaginator
    {
        return Reimbursement::with(['user', 'approver'])
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);
    }

    public function getFilteredReimbursements(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Reimbursement::with(['user', 'approver']);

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

            $query->whereBetween('date', [$startDate, $endDate]);
        } elseif (!empty($filters['start_date'])) {
            $startDate = Carbon::parse($filters['start_date'])->startOfDay();
            $query->where('date', '>=', $startDate);
        } elseif (!empty($filters['end_date'])) {
            $endDate = Carbon::parse($filters['end_date'])->endOfDay();
            $query->where('date', '<=', $endDate);
        }

        return $query->orderBy('created_at', 'desc')->paginate($perPage);
    }

    public function findById(int $id): ?Reimbursement
    {
        return Reimbursement::with(['user', 'approver'])->find($id);
    }

    public function create(array $data): Reimbursement
    {
        return Reimbursement::create($data);
    }

    public function update(int $id, array $data): bool
    {
        $reimbursement = $this->findById($id);
        return $reimbursement ? $reimbursement->update($data) : false;
    }

    public function delete(int $id): bool
    {
        $reimbursement = $this->findById($id);
        return $reimbursement ? $reimbursement->delete() : false;
    }

    public function getUserReimbursements(int $userId): Collection
    {
        return Reimbursement::where('user_id', $userId)
            ->with('approver')
            ->orderBy('created_at', 'desc')
            ->get();
    }

    // Method baru: Get user reimbursements dengan filter
    public function getUserReimbursementsWithFilters(int $userId, array $filters = []): Collection
    {
        $query = Reimbursement::where('user_id', $userId)
            ->with('approver');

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

            $query->whereBetween('date', [$startDate, $endDate]);
        } elseif (!empty($filters['start_date'])) {
            $startDate = Carbon::parse($filters['start_date'])->startOfDay();
            $query->where('date', '>=', $startDate);
        } elseif (!empty($filters['end_date'])) {
            $endDate = Carbon::parse($filters['end_date'])->endOfDay();
            $query->where('date', '<=', $endDate);
        }

        return $query->orderBy('created_at', 'desc')->get();
    }

    // Method baru: Get paginated user reimbursements dengan filter
    public function getPaginatedUserReimbursements(int $userId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Reimbursement::where('user_id', $userId)
            ->with('approver');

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

            $query->whereBetween('date', [$startDate, $endDate]);
        } elseif (!empty($filters['start_date'])) {
            $startDate = Carbon::parse($filters['start_date'])->startOfDay();
            $query->where('date', '>=', $startDate);
        } elseif (!empty($filters['end_date'])) {
            $endDate = Carbon::parse($filters['end_date'])->endOfDay();
            $query->where('date', '<=', $endDate);
        }

        return $query->orderBy('created_at', 'desc')->paginate($perPage);
    }

    public function getPendingReimbursements(): Collection
    {
        return Reimbursement::where('status', 'pending')
            ->with('user')
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function getReimbursementsByStatus(string $status): Collection
    {
        return Reimbursement::where('status', $status)
            ->with(['user', 'approver'])
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function updateReceipt(int $id, string $path): bool
    {
        $reimbursement = $this->findById($id);
        if ($reimbursement) {
            // Delete old receipt if exists
            if ($reimbursement->receipt_path && file_exists(storage_path('app/public/' . $reimbursement->receipt_path))) {
                unlink(storage_path('app/public/' . $reimbursement->receipt_path));
            }

            $reimbursement->receipt_path = $path;
            return $reimbursement->save();
        }
        return false;
    }
}
