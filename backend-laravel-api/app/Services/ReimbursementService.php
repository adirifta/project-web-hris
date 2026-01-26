<?php

namespace App\Services;

use App\Enums\ReimbursementStatus;
use App\Interfaces\ReimbursementRepositoryInterface;
use App\Models\Reimbursement;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ReimbursementService
{
    public function __construct(
        private ReimbursementRepositoryInterface $reimbursementRepository
    ) {}

    public function getAllReimbursements(array $filters = [])
    {
        $query = Reimbursement::with(['user', 'approver']);

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (isset($filters['start_date']) && isset($filters['end_date'])) {
            $query->whereBetween('date', [$filters['start_date'], $filters['end_date']]);
        }

        return $query->orderBy('created_at', 'desc')->paginate(15);
    }

    public function getReimbursementById(int $id): ?Reimbursement
    {
        return $this->reimbursementRepository->findById($id);
    }

    /**
     * @throws ValidationException
     */
    public function createReimbursement(User $user, array $data, ?UploadedFile $receipt = null): Reimbursement
    {
        $validator = Validator::make($data, [
            'type' => 'required|in:transportation,meal,accommodation,medical,other',
            'date' => 'required|date',
            'amount' => 'required|numeric|min:0|max:10000000',
            'description' => 'required|string|max:1000',
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        if (!$receipt) {
            throw ValidationException::withMessages([
                'receipt' => ['Receipt is required']
            ]);
        }

        // Validate receipt file
        $receiptValidator = Validator::make(['receipt' => $receipt], [
            'receipt' => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);

        if ($receiptValidator->fails()) {
            throw new ValidationException($receiptValidator);
        }

        // Store receipt
        $receiptPath = $receipt->store('reimbursements/receipts', 'public');

        $reimbursementData = [
            'user_id' => $user->id,
            'type' => $data['type'],
            'date' => $data['date'],
            'amount' => $data['amount'],
            'description' => $data['description'],
            'receipt_path' => $receiptPath,
            'status' => 'pending',
        ];

        return $this->reimbursementRepository->create($reimbursementData);
    }

    public function approveReimbursement(int $reimbursementId, User $approver): bool
    {
        $reimbursement = $this->reimbursementRepository->findById($reimbursementId);

        if (!$reimbursement) {
            return false;
        }

        return $this->reimbursementRepository->update($reimbursementId, [
            'status' => 'approved',
            'approved_by' => $approver->id,
            'approved_at' => now(),
        ]);
    }

    public function rejectReimbursement(int $reimbursementId, User $approver, string $reason): bool
    {
        $reimbursement = $this->reimbursementRepository->findById($reimbursementId);

        if (!$reimbursement) {
            return false;
        }

        return $this->reimbursementRepository->update($reimbursementId, [
            'status' => 'rejected',
            'approved_by' => $approver->id,
            'approved_at' => now(),
            'rejection_reason' => $reason,
        ]);
    }

    public function markAsPaid(int $reimbursementId, User $financeUser): bool
    {
        $reimbursement = $this->reimbursementRepository->findById($reimbursementId);

        Log::info('Marking reimbursement as paid: ', ['reimbursement_id' => $reimbursementId]);

        if (
            !$reimbursement || $reimbursement->status !== ReimbursementStatus::APPROVED
        ) {
            return false;
        }

        Log::info('Reimbursement found and is approved, proceeding to mark as paid.');

        return $this->reimbursementRepository->update($reimbursementId, [
            'status' => 'paid',
            'paid_at' => now(),
        ]);
    }

    public function updateReceipt(int $reimbursementId, UploadedFile $receipt): bool
    {
        $reimbursement = $this->reimbursementRepository->findById($reimbursementId);

        if (
            !$reimbursement || $reimbursement->status !== ReimbursementStatus::PENDING
        ) {
            return false;
        }

        // Validate receipt file
        $validator = Validator::make(['receipt' => $receipt], [
            'receipt' => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        // Store new receipt
        $receiptPath = $receipt->store('reimbursements/receipts', 'public');

        return $this->reimbursementRepository->updateReceipt($reimbursementId, $receiptPath);
    }

    public function getUserReimbursements(int $userId, array $filters = [])
    {
        if (!empty($filters)) {
            return $this->reimbursementRepository->getUserReimbursementsWithFilters($userId, $filters);
        }

        return $this->reimbursementRepository->getUserReimbursements($userId);
    }

    public function getPaginatedUserReimbursements(int $userId, array $filters = [], int $perPage = 15)
    {
        return $this->reimbursementRepository->getPaginatedUserReimbursements($userId, $filters, $perPage);
    }

    public function getPendingReimbursements()
    {
        return $this->reimbursementRepository->getPendingReimbursements();
    }
}
