<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Attendance;
use App\Models\Department;
use App\Models\Leave;
use App\Models\Position;
use App\Models\Reimbursement;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:sanctum');
    }

    public function stats(): JsonResponse
    {
        $user = Auth::user();
        $stats = [];

        if ($user->isSuperAdmin()) {
            $stats = $this->superAdminStats();
        } elseif ($user->isHR()) {
            $stats = $this->hrStats();
        } elseif ($user->isFinance()) {
            $stats = $this->financeStats();
        } elseif ($user->isWorker()) {
            $stats = $this->workerStats($user);
        }

        return response()->json([
            'data' => $stats
        ]);
    }

    private function superAdminStats(): array
    {
        $today = Carbon::today();

        return [
            'total_users' => User::count(),
            'total_active_users' => User::where('is_active', true)->count(),
            'total_departments' => Department::count(),
            'total_positions' => Position::count(),
            'today_attendance' => Attendance::whereDate('date', $today)->count(),
            'pending_leaves' => Leave::where('status', 'pending')->count(),
            'pending_reimbursements' => Reimbursement::where('status', 'pending')->count(),
            'total_reimbursements_amount' => Reimbursement::where('status', 'paid')->sum('amount'),
        ];
    }

    private function hrStats(): array
    {
        $today = Carbon::today();
        $startOfMonth = Carbon::now()->startOfMonth();

        return [
            'total_employees' => User::where('role', 'worker')->count(),
            'active_employees' => User::where('role', 'worker')->where('is_active', true)->count(),
            'today_present' => Attendance::whereDate('date', $today)
                ->where('status', 'present')
                ->count(),
            'today_late' => Attendance::whereDate('date', $today)
                ->where('status', 'late')
                ->count(),
            'monthly_absent' => Attendance::whereBetween('date', [$startOfMonth, Carbon::now()])
                ->where('status', 'absent')
                ->count(),
            'pending_leaves' => Leave::where('status', 'pending')->count(),
            'approved_leaves_this_month' => Leave::where('status', 'approved')
                ->whereMonth('created_at', Carbon::now()->month)
                ->count(),
        ];
    }

    private function financeStats(): array
    {
        $today = Carbon::today();
        $startOfMonth = Carbon::now()->startOfMonth();

        return [
            'pending_reimbursements' => Reimbursement::where('status', 'pending')->count(),
            'approved_reimbursements' => Reimbursement::where('status', 'approved')->count(),
            'paid_reimbursements_this_month' => Reimbursement::where('status', 'paid')
                ->whereMonth('paid_at', Carbon::now()->month)
                ->count(),
            'total_pending_amount' => Reimbursement::where('status', 'pending')->sum('amount'),
            'total_approved_amount' => Reimbursement::where('status', 'approved')->sum('amount'),
            'total_paid_amount_this_month' => Reimbursement::where('status', 'paid')
                ->whereMonth('paid_at', Carbon::now()->month)
                ->sum('amount'),
        ];
    }

    private function workerStats(User $user): array
    {
        $today = Carbon::today();
        $startOfMonth = Carbon::now()->startOfMonth();
        $endOfMonth = Carbon::now()->endOfMonth();

        // Calculate attendance
        $attendanceStats = Attendance::where('user_id', $user->id)
            ->whereBetween('date', [$startOfMonth, $endOfMonth])
            ->select(
                DB::raw('COUNT(CASE WHEN status = "present" THEN 1 END) as present'),
                DB::raw('COUNT(CASE WHEN status = "late" THEN 1 END) as late'),
                DB::raw('COUNT(CASE WHEN status = "absent" THEN 1 END) as absent'),
                DB::raw('SUM(late_minutes) as total_late_minutes'),
                DB::raw('SUM(overtime_minutes) as total_overtime_minutes')
            )
            ->first();

        // Calculate leaves
        $leaves = Leave::where('user_id', $user->id)
            ->whereYear('created_at', Carbon::now()->year)
            ->select(
                DB::raw('COUNT(CASE WHEN status = "pending" THEN 1 END) as pending'),
                DB::raw('COUNT(CASE WHEN status = "approved" THEN 1 END) as approved'),
                DB::raw('SUM(total_days) as total_leave_days')
            )
            ->first();

        // Calculate reimbursements
        $reimbursements = Reimbursement::where('user_id', $user->id)
            ->select(
                DB::raw('COUNT(CASE WHEN status = "pending" THEN 1 END) as pending'),
                DB::raw('COUNT(CASE WHEN status = "approved" THEN 1 END) as approved'),
                DB::raw('COUNT(CASE WHEN status = "paid" THEN 1 END) as paid'),
                DB::raw('SUM(CASE WHEN status = "paid" THEN amount ELSE 0 END) as total_received')
            )
            ->first();

        // Today's attendance
        $todayAttendance = Attendance::where('user_id', $user->id)
            ->whereDate('date', $today)
            ->first();

        return [
            'attendance' => [
                'present' => $attendanceStats->present ?? 0,
                'late' => $attendanceStats->late ?? 0,
                'absent' => $attendanceStats->absent ?? 0,
                'total_late_minutes' => $attendanceStats->total_late_minutes ?? 0,
                'total_overtime_minutes' => $attendanceStats->total_overtime_minutes ?? 0,
                'today_checked_in' => $todayAttendance && $todayAttendance->check_in,
                'today_checked_out' => $todayAttendance && $todayAttendance->check_out,
            ],
            'leaves' => [
                'pending' => $leaves->pending ?? 0,
                'approved' => $leaves->approved ?? 0,
                'total_leave_days' => $leaves->total_leave_days ?? 0,
            ],
            'reimbursements' => [
                'pending' => $reimbursements->pending ?? 0,
                'approved' => $reimbursements->approved ?? 0,
                'paid' => $reimbursements->paid ?? 0,
                'total_received' => $reimbursements->total_received ?? 0,
            ],
            'profile' => [
                'name' => $user->name,
                'department' => $user->department->name ?? 'N/A',
                'position' => $user->position->name ?? 'N/A',
                'join_date' => $user->join_date?->format('d M Y'),
            ]
        ];
    }

    public function recentActivities(): JsonResponse
    {
        $user = Auth::user();
        $activities = [];

        if ($user->isSuperAdmin() || $user->isHR()) {
            // Get recent leaves
            $leaves = Leave::with('user')
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get()
                ->map(function ($leave) {
                    return [
                        'type' => 'leave',
                        'action' => $leave->status,
                        'description' => $leave->user->name . ' applied for ' . $leave->type . ' leave',
                        'date' => $leave->created_at->format('Y-m-d H:i'),
                        'user' => $leave->user->name,
                    ];
                });

            // Get recent attendance
            $attendances = Attendance::with('user')
                ->whereDate('created_at', Carbon::today())
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get()
                ->map(function ($attendance) {
                    return [
                        'type' => 'attendance',
                        'action' => 'check_in',
                        'description' => $attendance->user->name . ' checked in at ' .
                            ($attendance->check_in ? $attendance->check_in->format('H:i') : 'N/A'),
                        'date' => $attendance->created_at->format('Y-m-d H:i'),
                        'user' => $attendance->user->name,
                    ];
                });

            $activities = $leaves->merge($attendances)->sortByDesc('date')->take(10)->values();
        } elseif ($user->isFinance()) {
            $reimbursements = Reimbursement::with('user')
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get()
                ->map(function ($reimbursement) {
                    return [
                        'type' => 'reimbursement',
                        'action' => $reimbursement->status,
                        'description' => $reimbursement->user->name . ' submitted reimbursement for ' .
                            number_format($reimbursement->amount, 0, ',', '.'),
                        'date' => $reimbursement->created_at->format('Y-m-d H:i'),
                        'user' => $reimbursement->user->name,
                        'amount' => $reimbursement->amount,
                    ];
                });

            $activities = $reimbursements;
        } elseif ($user->isWorker()) {
            // Worker's own activities
            $activities = collect();

            // Recent leaves
            $leaves = Leave::where('user_id', $user->id)
                ->orderBy('created_at', 'desc')
                ->limit(5)
                ->get()
                ->map(function ($leave) {
                    return [
                        'type' => 'leave',
                        'action' => $leave->status,
                        'description' => ucfirst($leave->type) . ' leave ' . $leave->status,
                        'date' => $leave->created_at->format('Y-m-d H:i'),
                        'details' => $leave->reason,
                    ];
                });

            // Recent reimbursements
            $reimbursements = Reimbursement::where('user_id', $user->id)
                ->orderBy('created_at', 'desc')
                ->limit(5)
                ->get()
                ->map(function ($reimbursement) {
                    return [
                        'type' => 'reimbursement',
                        'action' => $reimbursement->status,
                        'description' => 'Reimbursement ' . $reimbursement->status . ' - Rp ' .
                            number_format($reimbursement->amount, 0, ',', '.'),
                        'date' => $reimbursement->created_at->format('Y-m-d H:i'),
                        'amount' => $reimbursement->amount,
                    ];
                });

            $activities = $leaves->merge($reimbursements)->sortByDesc('date')->take(10)->values();
        }

        return response()->json([
            'data' => $activities
        ]);
    }
}
