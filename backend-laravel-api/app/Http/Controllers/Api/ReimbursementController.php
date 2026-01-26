<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Reimbursement\StoreReimbursementRequest;
use App\Http\Resources\ReimbursementResource;
use App\Models\Reimbursement;
use App\Services\ReimbursementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReimbursementController extends Controller
{
    public function __construct(
        private ReimbursementService $reimbursementService
    ){}

    public function index(Request $request): JsonResponse
    {
        $reimbursements = $this->reimbursementService->getAllReimbursements($request->all());

        return response()->json([
            'data' => ReimbursementResource::collection($reimbursements),
            'meta' => [
                'total' => $reimbursements->total(),
                'per_page' => $reimbursements->perPage(),
                'current_page' => $reimbursements->currentPage(),
                'last_page' => $reimbursements->lastPage(),
            ]
        ]);
    }

    public function store(StoreReimbursementRequest $request): JsonResponse
    {
        $user = Auth::user();

        try {
            $reimbursement = $this->reimbursementService->createReimbursement(
                $user,
                $request->validated(),
                $request->file('receipt')
            );

            return response()->json([
                'message' => 'Reimbursement request submitted successfully',
                'data' => new ReimbursementResource($reimbursement)
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        }
    }

    public function myReimbursements(Request $request): JsonResponse
    {
        $user = Auth::user();

        $filters = $request->only(['status', 'type', 'start_date', 'end_date']);

        $reimbursements = $this->reimbursementService->getUserReimbursements($user->id, $filters);

        return response()->json([
            'data' => ReimbursementResource::collection($reimbursements)
        ]);
    }

    public function approve(int $id): JsonResponse
    {
        $approver = Auth::user();
        $approved = $this->reimbursementService->approveReimbursement($id, $approver);

        if (!$approved) {
            return response()->json([
                'message' => 'Reimbursement not found'
            ], 404);
        }

        $reimbursement = $this->reimbursementService->getReimbursementById($id);

        return response()->json([
            'message' => 'Reimbursement approved successfully',
            'data' => new ReimbursementResource($reimbursement)
        ]);
    }

    public function reject(int $id, Request $request): JsonResponse
    {
        $request->validate([
            'reason' => 'required|string|max:500'
        ]);

        $approver = Auth::user();
        $rejected = $this->reimbursementService->rejectReimbursement($id, $approver, $request->reason);

        if (!$rejected) {
            return response()->json([
                'message' => 'Reimbursement not found'
            ], 404);
        }

        $reimbursement = $this->reimbursementService->getReimbursementById($id);

        return response()->json([
            'message' => 'Reimbursement rejected successfully',
            'data' => new ReimbursementResource($reimbursement)
        ]);
    }

    public function markAsPaid(int $id): JsonResponse
    {
        $financeUser = Auth::user();

        if (!$financeUser->isFinance()) {
            return response()->json([
                'message' => 'Only finance can mark as paid'
            ], 403);
        }

        $marked = $this->reimbursementService->markAsPaid($id, $financeUser);

        if (!$marked) {
            return response()->json([
                'message' => 'Reimbursement not found or not approved'
            ], 404);
        }

        $reimbursement = $this->reimbursementService->getReimbursementById($id);

        return response()->json([
            'message' => 'Reimbursement marked as paid successfully',
            'data' => new ReimbursementResource($reimbursement)
        ]);
    }

    public function uploadReceipt(int $id, Request $request): JsonResponse
    {
        $reimbursement = Reimbursement::findOrFail($id);

        // Policy check
        if (Auth::user()->cannot('uploadReceipt', $reimbursement)) {
            return response()->json([
                'message' => 'Unauthorized',
                'errors' => [
                    'reimbursement' => [
                        'Anda tidak memiliki izin untuk mengunggah bukti untuk reimbursement ini.'
                    ]
                ]
            ], 403);
        }

        $request->validate([
            'receipt' => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120'
        ]);

        try {
            $updated = $this->reimbursementService->updateReceipt($id, $request->file('receipt'));

            if (!$updated) {
                return response()->json([
                    'message' => 'Reimbursement not found or cannot be updated'
                ], 404);
            }

            $reimbursement = $this->reimbursementService->getReimbursementById($id);

            return response()->json([
                'message' => 'Receipt uploaded successfully',
                'data' => new ReimbursementResource($reimbursement)
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        }
    }

    public function show(int $id): JsonResponse
    {
        $reimbursement = $this->reimbursementService->getReimbursementById($id);

        if (!$reimbursement) {
            return response()->json([
                'message' => 'Reimbursement not found'
            ], 404);
        }

        return response()->json([
            'data' => new ReimbursementResource($reimbursement)
        ]);
    }

    public function pendingReimbursements(): JsonResponse
    {
        $user = Auth::user();
        if (!$user->isFinance() && !$user->isSuperAdmin()) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $reimbursements = $this->reimbursementService->getPendingReimbursements();

        return response()->json([
            'data' => ReimbursementResource::collection($reimbursements)
        ]);
    }

    public function userReimbursements(int $userId): JsonResponse
    {
        $user = Auth::user();
        if (!$user->isFinance() && !$user->isSuperAdmin()) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $reimbursements = $this->reimbursementService->getUserReimbursements($userId);

        return response()->json([
            'data' => ReimbursementResource::collection($reimbursements)
        ]);
    }
}
