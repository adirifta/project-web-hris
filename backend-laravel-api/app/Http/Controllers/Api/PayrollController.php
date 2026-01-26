<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Payroll\StorePayrollRequest;
use App\Http\Requests\Payroll\UpdatePayrollRequest;
use App\Http\Resources\PayrollResource;
use App\Services\PayrollService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class PayrollController extends Controller
{
    public function __construct(
        private PayrollService $payrollService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = Auth::user();

        // Hanya HR, Finance, dan Superadmin yang bisa melihat semua payroll
        if (!$user->isHR() && !$user->isFinance() && !$user->isSuperAdmin()) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $payrolls = $this->payrollService->getAllPayrolls($request->all());

        return response()->json([
            'data' => PayrollResource::collection($payrolls),
            'meta' => [
                'total' => $payrolls->total(),
                'per_page' => $payrolls->perPage(),
                'current_page' => $payrolls->currentPage(),
                'last_page' => $payrolls->lastPage(),
            ]
        ]);
    }

    public function store(StorePayrollRequest $request): JsonResponse
    {
        $user = Auth::user();

        // Hanya HR, Finance, dan Superadmin yang bisa membuat payroll
        if (!$user->isHR() && !$user->isFinance() && !$user->isSuperAdmin()) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        try {
            $payroll = $this->payrollService->createPayroll($request->validated());

            return response()->json([
                'message' => 'Payroll created successfully',
                'data' => new PayrollResource($payroll)
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        }
    }

    public function show(int $id): JsonResponse
    {
        $user = Auth::user();
        $payroll = $this->payrollService->getPayrollById($id);

        if (!$payroll) {
            return response()->json([
                'message' => 'Payroll not found'
            ], 404);
        }

        // Worker hanya bisa melihat payroll mereka sendiri
        if ($user->isWorker() && $payroll->user_id !== $user->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        return response()->json([
            'data' => new PayrollResource($payroll)
        ]);
    }

    public function update(UpdatePayrollRequest $request, int $id): JsonResponse
    {
        $user = Auth::user();

        // Hanya HR, Finance, dan Superadmin yang bisa mengupdate payroll
        if (!$user->isHR() && !$user->isFinance() && !$user->isSuperAdmin()) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $updated = $this->payrollService->updatePayroll($id, $request->validated());

        if (!$updated) {
            return response()->json([
                'message' => 'Payroll not found'
            ], 404);
        }

        $payroll = $this->payrollService->getPayrollById($id);

        return response()->json([
            'message' => 'Payroll updated successfully',
            'data' => new PayrollResource($payroll)
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $user = Auth::user();

        // Hanya HR, Finance, dan Superadmin yang bisa menghapus payroll
        if (!$user->isHR() && !$user->isFinance() && !$user->isSuperAdmin()) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $deleted = $this->payrollService->deletePayroll($id);

        if (!$deleted) {
            return response()->json([
                'message' => 'Payroll not found'
            ], 404);
        }

        return response()->json([
            'message' => 'Payroll deleted successfully'
        ]);
    }

    public function myPayrolls(Request $request): JsonResponse
    {
        $user = Auth::user();

        // Get filters from request
        $filters = $request->only(['month', 'status', 'year', 'payroll_number', 'sort_by', 'sort_direction']);

        // Validate filters
        $validator = Validator::make($filters, [
            'month' => 'nullable|date_format:Y-m',
            'status' => 'nullable|in:draft,pending,approved,paid,cancelled',
            'year' => 'nullable|integer|min:2000|max:' . date('Y'),
            'payroll_number' => 'nullable|string|max:50',
            'sort_by' => 'nullable|in:period_start,period_end,basic_salary,net_salary,created_at',
            'sort_direction' => 'nullable|in:asc,desc',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        // Get paginated payrolls with filters
        $perPage = $request->get('per_page', 15);
        $payrolls = $this->payrollService->getUserPayrollsPaginated($user->id, $filters, $perPage);

        return response()->json([
            'data' => PayrollResource::collection($payrolls),
            'meta' => [
                'total' => $payrolls->total(),
                'per_page' => $payrolls->perPage(),
                'current_page' => $payrolls->currentPage(),
                'last_page' => $payrolls->lastPage(),
            ],
            'filters' => $filters
        ]);
    }

    public function approve(int $id): JsonResponse
    {
        $user = Auth::user();

        // Hanya HR dan Superadmin yang bisa approve payroll
        if (!$user->isHR() && !$user->isSuperAdmin()) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $approved = $this->payrollService->approvePayroll($id, $user);

        if (!$approved) {
            return response()->json([
                'message' => 'Payroll not found'
            ], 404);
        }

        $payroll = $this->payrollService->getPayrollById($id);

        return response()->json([
            'message' => 'Payroll approved successfully',
            'data' => new PayrollResource($payroll)
        ]);
    }

    public function markAsPaid(int $id, Request $request): JsonResponse
    {
        $user = Auth::user();

        // Hanya Finance dan Superadmin yang bisa mark as paid
        if (!$user->isFinance() && !$user->isSuperAdmin()) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $request->validate([
            'payment_date' => 'nullable|date'
        ]);

        $paid = $this->payrollService->markAsPaid($id, $request->payment_date);

        if (!$paid) {
            return response()->json([
                'message' => 'Payroll not found'
            ], 404);
        }

        $payroll = $this->payrollService->getPayrollById($id);

        return response()->json([
            'message' => 'Payroll marked as paid successfully',
            'data' => new PayrollResource($payroll)
        ]);
    }

    public function summary(Request $request): JsonResponse
    {
        $user = Auth::user();

        // Hanya HR, Finance, dan Superadmin yang bisa melihat summary
        if (!$user->isHR() && !$user->isFinance() && !$user->isSuperAdmin()) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $month = $request->get('month', date('Y-m'));
        $summary = $this->payrollService->getPayrollSummary($month);

        return response()->json([
            'data' => $summary
        ]);
    }

    public function generateForUser(Request $request, int $userId): JsonResponse
    {
        $user = Auth::user();

        // Hanya HR, Finance, dan Superadmin yang bisa generate payroll
        if (!$user->isHR() && !$user->isFinance() && !$user->isSuperAdmin()) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $request->validate([
            'period_start' => 'required|date',
            'period_end' => 'required|date|after_or_equal:period_start',
        ]);

        $targetUser = \App\Models\User::find($userId);
        if (!$targetUser) {
            return response()->json([
                'message' => 'User not found'
            ], 404);
        }

        try {
            $payroll = $this->payrollService->generatePayrollForUser($targetUser, [
                'start' => $request->period_start,
                'end' => $request->period_end,
            ]);

            return response()->json([
                'message' => 'Payroll generated successfully',
                'data' => new PayrollResource($payroll)
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to generate payroll',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function downloadSlip(int $id): Response
    {
        $user = Auth::user();
        $payroll = $this->payrollService->getPayrollById($id);

        if (!$payroll) {
            abort(404, 'Payroll not found');
        }

        // Worker hanya bisa download slip mereka sendiri
        if ($user->isWorker() && $payroll->user_id !== $user->id) {
            abort(403, 'Forbidden');
        }

        // Data untuk PDF
        $data = [
            'payroll' => $payroll,
            'company' => [
                'name' => config('app.name', 'HRIS Company'),
                'address' => 'Jl. Contoh No. 123, Jakarta 12345',
                'phone' => '(021) 1234-5678',
                'email' => 'hr@hriscompany.com',
                'website' => 'www.hriscompany.com',
            ],
            'employee' => [
                'name' => $payroll->user->name,
                'employee_number' => $payroll->user->employee->employee_number ?? '-',
                'position' => $payroll->user->position->name ?? '-',
                'department' => $payroll->user->department->name ?? '-',
                'join_date' => $payroll->user->join_date?->format('d F Y') ?? '-',
            ],
            'generated_at' => now()->format('d F Y H:i:s'),
        ];

        // Generate PDF
        $pdf = PDF::loadView('pdf.payroll-slip', $data);

        // Set paper size and orientation
        $pdf->setPaper('A4', 'portrait');

        // Download PDF
        return $pdf->download("payroll-slip-{$payroll->payroll_number}.pdf");
    }

    /**
     * View PDF in browser
     */
    public function viewSlip(int $id): Response
    {
        $user = Auth::user();
        $payroll = $this->payrollService->getPayrollById($id);

        if (!$payroll) {
            abort(404, 'Payroll not found');
        }

        if ($user->isWorker() && $payroll->user_id !== $user->id) {
            abort(403, 'Forbidden');
        }

        $data = [
            'payroll' => $payroll,
            'company' => [
                'name' => config('app.name', 'HRIS Company'),
                'address' => 'Jl. Contoh No. 123, Jakarta 12345',
                'phone' => '(021) 1234-5678',
            ],
            'employee' => [
                'name' => $payroll->user->name,
                'employee_number' => $payroll->user->employee->employee_number ?? '-',
                'position' => $payroll->user->position->name ?? '-',
                'department' => $payroll->user->department->name ?? '-',
            ],
            'generated_at' => now()->format('d F Y H:i:s'),
        ];

        $pdf = PDF::loadView('pdf.payroll-slip', $data);
        $pdf->setPaper('A4', 'portrait');

        return $pdf->stream("payroll-slip-{$payroll->payroll_number}.pdf");
    }

    /**
     * Get slip data (JSON format)
     */
    public function slipData(int $id): JsonResponse
    {
        $user = Auth::user();
        $payroll = $this->payrollService->getPayrollById($id);

        if (!$payroll) {
            return response()->json([
                'message' => 'Payroll not found'
            ], 404);
        }

        if ($user->isWorker() && $payroll->user_id !== $user->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $slipData = [
            'payroll' => new PayrollResource($payroll),
            'company' => [
                'name' => config('app.name', 'HRIS Company'),
                'address' => 'Jl. Contoh No. 123, Jakarta',
                'phone' => '(021) 12345678',
            ],
            'employee' => [
                'name' => $payroll->user->name,
                'employee_number' => $payroll->user->employee->employee_number ?? '-',
                'position' => $payroll->user->position->name ?? '-',
                'department' => $payroll->user->department->name ?? '-',
            ],
            'generated_at' => now()->format('d F Y H:i:s'),
            'pdf_download_url' => url("/api/v1/payrolls/{$id}/slip-pdf"),
            'pdf_view_url' => url("/api/v1/payrolls/{$id}/slip-view"),
        ];

        return response()->json([
            'message' => 'Payroll slip data',
            'data' => $slipData
        ]);
    }
}
