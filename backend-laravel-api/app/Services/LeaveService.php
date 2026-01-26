<?php

namespace App\Services;

use App\Enums\LeaveStatus;
use App\Interfaces\LeaveRepositoryInterface;
use App\Models\Leave;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class LeaveService
{
    public function __construct(
        private LeaveRepositoryInterface $leaveRepository
    ) {}

    public function getAllLeaves(array $filters = [])
    {
        $query = Leave::with(['user', 'approver']);

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (isset($filters['start_date']) && isset($filters['end_date'])) {
            $query->whereBetween('start_date', [$filters['start_date'], $filters['end_date']]);
        }

        return $query->orderBy('created_at', 'desc')->paginate(15);
    }

    public function getLeaveById(int $id): ?Leave
    {
        return $this->leaveRepository->findById($id);
    }

    /**
     * @throws ValidationException
     */
    public function createLeave(User $user, array $data): Leave
    {
        Log::info('Creating leave with data: ', $data);

        $validator = Validator::make($data, [
            'type' => 'required|in:annual,sick,personal,maternity,paternity',
            'start_date' => 'required|date|after_or_equal:today',
            'end_date' => 'required|date|after_or_equal:start_date',
            'reason' => 'required|string|max:1000',
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $startDate = Carbon::parse($data['start_date']);
        $endDate = Carbon::parse($data['end_date']);
        $totalDays = $startDate->diffInDays($endDate) + 1;

        if ($totalDays > 30) {
            throw ValidationException::withMessages([
                'end_date' => ['Leave cannot exceed 30 days']
            ]);
        }

        $leaveData = [
            'user_id' => $user->id,
            'type' => $data['type'],
            'start_date' => $startDate,
            'end_date' => $endDate,
            'total_days' => $totalDays,
            'reason' => $data['reason'],
            'status' => 'pending',
        ];

        return $this->leaveRepository->create($leaveData);
    }

    public function approveLeave(int $leaveId, User $approver): bool
    {
        $leave = $this->leaveRepository->findById($leaveId);

        if (!$leave) {
            return false;
        }

        return $this->leaveRepository->update($leaveId, [
            'status' => 'approved',
            'approved_by' => $approver->id,
            'approved_at' => now(),
        ]);
    }

    public function rejectLeave(int $leaveId, User $approver, string $reason): bool
    {
        $leave = $this->leaveRepository->findById($leaveId);

        if (!$leave) {
            return false;
        }

        return $this->leaveRepository->update($leaveId, [
            'status' => 'rejected',
            'approved_by' => $approver->id,
            'approved_at' => now(),
            'rejection_reason' => $reason,
        ]);
    }

    public function cancelLeave(int $leaveId, User $user): bool
    {
        $leave = $this->leaveRepository->findById($leaveId);

        if (!$leave || $leave->user_id !== $user->id) {
            return false;
        }

        if ($leave->status !== LeaveStatus::PENDING) {
            throw ValidationException::withMessages([
                'leave' => ['Only pending leaves can be cancelled']
            ]);
        }

        return $this->leaveRepository->update($leaveId, [
            'status' => 'cancelled',
        ]);
    }

    public function getUserLeaves(int $userId)
    {
        return $this->leaveRepository->getUserLeaves($userId);
    }

    public function getPendingLeaves()
    {
        return $this->leaveRepository->getPendingLeaves();
    }
}
