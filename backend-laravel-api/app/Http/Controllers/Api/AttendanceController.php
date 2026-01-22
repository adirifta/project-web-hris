<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Attendance\CheckInRequest;
use App\Http\Resources\AttendanceResource;
use App\Services\AttendanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AttendanceController extends Controller
{
    private AttendanceService $attendanceService;

    public function __construct(AttendanceService $attendanceService)
    {
        $this->attendanceService = $attendanceService;
    }

    public function index(Request $request): JsonResponse
    {
        // Only HR/Superadmin can access
        $user = Auth::user();
        if (!$user->isHR() && !$user->isSuperAdmin()) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $filters = $request->only(['date', 'department_id', 'status']);
        $perPage = $request->get('per_page', 15);

        // Get all attendances with filters
        $attendances = \App\Models\Attendance::with('user')
            ->when(isset($filters['date']), function ($query) use ($filters) {
                $query->whereDate('date', $filters['date']);
            })
            ->when(isset($filters['department_id']), function ($query) use ($filters) {
                $query->whereHas('user', function ($q) use ($filters) {
                    $q->where('department_id', $filters['department_id']);
                });
            })
            ->when(isset($filters['status']), function ($query) use ($filters) {
                $query->where('status', $filters['status']);
            })
            ->orderBy('date', 'desc')
            ->paginate($perPage);

        return response()->json([
            'data' => AttendanceResource::collection($attendances),
            'meta' => [
                'total' => $attendances->total(),
                'per_page' => $attendances->perPage(),
                'current_page' => $attendances->currentPage(),
                'last_page' => $attendances->lastPage(),
            ]
        ]);
    }

    public function checkIn(CheckInRequest $request): JsonResponse
    {
        $user = Auth::user();

        if (!$user->isWorker()) {
            return response()->json([
                'message' => 'Only workers can check in'
            ], 403);
        }

        try {
            $attendance = $this->attendanceService->checkIn($user, $request->validated());

            return response()->json([
                'message' => 'Checked in successfully',
                'data' => new AttendanceResource($attendance)
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        }
    }

    public function checkOut(): JsonResponse
    {
        $user = Auth::user();

        if (!$user->isWorker()) {
            return response()->json([
                'message' => 'Only workers can check out'
            ], 403);
        }

        try {
            $attendance = $this->attendanceService->checkOut($user);

            return response()->json([
                'message' => 'Checked out successfully',
                'data' => new AttendanceResource($attendance)
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        }
    }

    public function myAttendance(Request $request): JsonResponse
    {
        $user = Auth::user();
        $month = $request->get('month', date('Y-m'));

        $summary = $this->attendanceService->getAttendanceSummary($user->id, $month);

        return response()->json([
            'data' => [
                'summary' => [
                    'total_present' => $summary['total_present'],
                    'total_late' => $summary['total_late'],
                    'total_absent' => $summary['total_absent'],
                    'total_leave' => $summary['total_leave'],
                    'total_late_minutes' => $summary['total_late_minutes'],
                    'total_overtime_minutes' => $summary['total_overtime_minutes'],
                ],
                'attendances' => AttendanceResource::collection($summary['attendances'])
            ]
        ]);
    }

    public function todayStatus(): JsonResponse
    {
        $user = Auth::user();

        $todayAttendance = $this->attendanceService->getTodayAttendance($user->id);

        $checkInTime = $todayAttendance?->check_in ? date('H:i', strtotime($todayAttendance->check_in)) : null;
        $checkOutTime = $todayAttendance?->check_out ? date('H:i', strtotime($todayAttendance->check_out)) : null;

        return response()->json([
            'data' => [
                'has_checked_in' => $todayAttendance && $todayAttendance->check_in,
                'has_checked_out' => $todayAttendance && $todayAttendance->check_out,
                'check_in_time' => $checkInTime,
                'check_out_time' => $checkOutTime,
                'status' => $todayAttendance?->status,
                'attendance' => $todayAttendance ? new AttendanceResource($todayAttendance) : null
            ]
        ]);
    }

    public function userAttendance(Request $request, int $userId): JsonResponse
    {
        $user = Auth::user();
        if (!$user->isHR() && !$user->isSuperAdmin()) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $month = $request->get('month', date('Y-m'));

        $summary = $this->attendanceService->getAttendanceSummary($userId, $month);

        return response()->json([
            'data' => [
                'summary' => [
                    'total_present' => $summary['total_present'],
                    'total_late' => $summary['total_late'],
                    'total_absent' => $summary['total_absent'],
                    'total_leave' => $summary['total_leave'],
                    'total_late_minutes' => $summary['total_late_minutes'],
                    'total_overtime_minutes' => $summary['total_overtime_minutes'],
                ],
                'attendances' => AttendanceResource::collection($summary['attendances'])
            ]
        ]);
    }

    public function departmentAttendance(Request $request, int $departmentId): JsonResponse
    {
        $user = Auth::user();
        if (!$user->isHR() && !$user->isSuperAdmin()) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $date = $request->get('date', date('Y-m-d'));

        $attendances = $this->attendanceService->getDepartmentAttendance($departmentId, $date);

        return response()->json([
            'data' => AttendanceResource::collection($attendances)
        ]);
    }
}
