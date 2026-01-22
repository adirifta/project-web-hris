<?php

namespace App\Services;

use App\Interfaces\AttendanceRepositoryInterface;
use App\Models\Attendance;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class AttendanceService
{
    public function __construct(
        private AttendanceRepositoryInterface $attendanceRepository
    ) {}

    public function checkIn(User $user, array $data): Attendance
    {
        // Set timezone ke Indonesia
        date_default_timezone_set('Asia/Jakarta');
        $today = date('Y-m-d');
        $currentTime = date('H:i:s');

        $existing = Attendance::where('user_id', $user->id)
            ->whereDate('date', $today)
            ->first();

        if ($existing && $existing->check_in) {
            throw ValidationException::withMessages([
                'attendance' => ['Anda sudah check in hari ini.']
            ]);
        }

        $lateMinutes = 0;

        // Jika check-in setelah jam 9:00
        $checkInTime = strtotime($currentTime);
        $officeStartTime = strtotime('09:00:00');

        if ($checkInTime > $officeStartTime) {
            $lateMinutes = ($checkInTime - $officeStartTime) / 60; // Convert to minutes
        }

        $attendanceData = [
            'user_id' => $user->id,
            'date' => $today,
            'check_in' => $currentTime,
            'status' => $lateMinutes > 0 ? 'late' : 'present',
            'late_minutes' => $lateMinutes,
            'notes' => $data['notes'] ?? null,
        ];

        if ($existing) {
            $existing->update($attendanceData);
            return $existing;
        }

        return Attendance::create($attendanceData);
    }

    public function checkOut(User $user): Attendance
    {
        // Set timezone ke Indonesia
        date_default_timezone_set('Asia/Jakarta');
        $today = date('Y-m-d');
        $currentTime = date('H:i:s');

        $attendance = Attendance::where('user_id', $user->id)
            ->whereDate('date', $today)
            ->first();

        if (!$attendance || !$attendance->check_in) {
            throw ValidationException::withMessages([
                'attendance' => ['Anda perlu check in terlebih dahulu.']
            ]);
        }

        if ($attendance->check_out) {
            throw ValidationException::withMessages([
                'attendance' => ['Anda sudah check out hari ini.']
            ]);
        }

        // Hitung overtime jika lebih dari 8 jam kerja
        $checkInTime = strtotime($attendance->check_in);
        $checkOutTime = strtotime($currentTime);

        $workMinutes = ($checkOutTime - $checkInTime) / 60; // Convert to minutes
        $overtimeMinutes = max(0, $workMinutes - (8 * 60)); // 8 jam = 480 menit

        $attendance->update([
            'check_out' => $currentTime,
            'overtime_minutes' => $overtimeMinutes,
        ]);

        return $attendance;
    }

    public function getUserAttendanceHistory(int $userId, array $filters): Collection
    {
        $query = Attendance::where('user_id', $userId);

        if (isset($filters['month'])) {
            $month = $filters['month'];
            $query->whereRaw("DATE_FORMAT(date, '%Y-%m') = ?", [$month]);
        }

        if (isset($filters['start_date']) && isset($filters['end_date'])) {
            $query->whereBetween('date', [
                $filters['start_date'],
                $filters['end_date']
            ]);
        }

        return $query->orderBy('date', 'desc')->get();
    }

    public function getAttendanceSummary(int $userId, string $month = null): array
    {
        // Jika month tidak disediakan, gunakan bulan saat ini
        if (!$month) {
            $month = date('Y-m');
        }

        $attendances = Attendance::where('user_id', $userId)
            ->whereRaw("DATE_FORMAT(date, '%Y-%m') = ?", [$month])
            ->orderBy('date', 'asc')
            ->get();

        $totalPresent = $attendances->where('status', 'present')->count();
        $totalLate = $attendances->where('status', 'late')->count();
        $totalAbsent = $attendances->where('status', 'absent')->count();
        $totalLeave = $attendances->where('status', 'leave')->count();

        $totalLateMinutes = $attendances->sum('late_minutes');
        $totalOvertimeMinutes = $attendances->sum('overtime_minutes');

        return [
            'total_present' => $totalPresent,
            'total_late' => $totalLate,
            'total_absent' => $totalAbsent,
            'total_leave' => $totalLeave,
            'total_late_minutes' => $totalLateMinutes,
            'total_overtime_minutes' => $totalOvertimeMinutes,
            'attendances' => $attendances,
        ];
    }

    public function getTodayAttendance(int $userId): ?Attendance
    {
        $today = date('Y-m-d');
        return Attendance::where('user_id', $userId)
            ->whereDate('date', $today)
            ->first();
    }

    public function getDepartmentAttendance(int $departmentId, string $date): Collection
    {
        return Attendance::join('users', 'attendances.user_id', '=', 'users.id')
            ->where('users.department_id', $departmentId)
            ->whereDate('attendances.date', $date)
            ->with('user')
            ->select('attendances.*')
            ->get();
    }

    public function getAllAttendances(array $filters = []): LengthAwarePaginator
    {
        $query = Attendance::with('user');

        if (isset($filters['date'])) {
            $query->whereDate('date', $filters['date']);
        }

        if (isset($filters['department_id'])) {
            $query->whereHas('user', function ($q) use ($filters) {
                $q->where('department_id', $filters['department_id']);
            });
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }

        return $query->orderBy('date', 'desc')->paginate(15);
    }
}
