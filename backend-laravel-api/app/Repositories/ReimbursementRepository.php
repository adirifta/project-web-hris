<?php

namespace App\Repositories;

use App\Interfaces\ReimbursementRepositoryInterface;
use App\Models\Reimbursement;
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
