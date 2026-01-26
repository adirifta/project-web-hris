<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Leave\StoreLeaveRequest;
use App\Http\Requests\Leave\UpdateLeaveRequest;
use App\Http\Resources\LeaveResource;
use App\Services\LeaveService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LeaveController extends Controller
{

    public function __construct(
        private LeaveService $leaveService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(['status', 'type', 'start_date', 'end_date']);

        $leaves = $this->leaveService->getAllLeaves($filters);

        return response()->json([
            'data' => LeaveResource::collection($leaves),
            'meta' => [
                'current_page' => $leaves->currentPage(),
                'total' => $leaves->total(),
                'per_page' => $leaves->perPage(),
            ]
        ]);
    }

    public function store(StoreLeaveRequest $request): JsonResponse
    {
        $user = Auth::user();
        $leave = $this->leaveService->createLeave($user, $request->validated());

        return response()->json([
            'message' => 'Leave request submitted successfully',
            'data' => new LeaveResource($leave)
        ], 201);
    }

     public function myLeaves(Request $request): JsonResponse
    {
        $user = Auth::user();

        // Tambahkan parameter filter dari request
        $filters = $request->only(['status', 'type', 'start_date', 'end_date']);

        // Panggil service dengan filter
        $leaves = $this->leaveService->getUserLeaves($user->id, $filters);

        return response()->json([
            'data' => LeaveResource::collection($leaves)
        ]);
    }

    public function approve(int $id, Request $request): JsonResponse
    {
        $approver = Auth::user();
        $approved = $this->leaveService->approveLeave($id, $approver);

        if (!$approved) {
            return response()->json([
                'message' => 'Leave not found'
            ], 404);
        }

        $leave = $this->leaveService->getLeaveById($id);

        return response()->json([
            'message' => 'Leave approved successfully',
            'data' => new LeaveResource($leave)
        ]);
    }

    public function reject(int $id, Request $request): JsonResponse
    {
        $request->validate([
            'reason' => 'required|string|max:500'
        ]);

        $approver = Auth::user();
        $rejected = $this->leaveService->rejectLeave($id, $approver, $request->reason);

        if (!$rejected) {
            return response()->json([
                'message' => 'Leave not found'
            ], 404);
        }

        $leave = $this->leaveService->getLeaveById($id);

        return response()->json([
            'message' => 'Leave rejected successfully',
            'data' => new LeaveResource($leave)
        ]);
    }

    public function cancel(int $id): JsonResponse
    {
        $user = Auth::user();

        try {
            $cancelled = $this->leaveService->cancelLeave($id, $user);

            if (!$cancelled) {
                return response()->json([
                    'message' => 'Leave not found'
                ], 404);
            }

            $leave = $this->leaveService->getLeaveById($id);

            return response()->json([
                'message' => 'Leave cancelled successfully',
                'data' => new LeaveResource($leave)
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'errors' => $e->errors()
            ], 422);
        }
    }

    public function show(int $id): JsonResponse
    {
        $leave = $this->leaveService->getLeaveById($id);

        if (!$leave) {
            return response()->json([
                'message' => 'Leave not found'
            ], 404);
        }

        return response()->json([
            'data' => new LeaveResource($leave)
        ]);
    }

    public function pendingLeaves(Request $request): JsonResponse
    {
        $filters = $request->only(['type', 'start_date', 'end_date']);
        $filters['status'] = 'pending';

        $leaves = $this->leaveService->getAllLeaves($filters);

        return response()->json([
            'data' => LeaveResource::collection($leaves)
        ]);
    }

    public function userLeaves(int $userId): JsonResponse
    {
        $user = Auth::user();
        if (!$user->isHR() && !$user->isSuperAdmin()) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $leaves = $this->leaveService->getUserLeaves($userId);

        return response()->json([
            'data' => LeaveResource::collection($leaves)
        ]);
    }
}
