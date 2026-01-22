<?php

namespace App\Repositories;

use App\Interfaces\AttendanceRepositoryInterface;
use App\Models\Attendance;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class AttendanceRepository implements AttendanceRepositoryInterface
{
    public function getAll(): Collection
    {
        return Attendance::with('user')->orderBy('date', 'desc')->get();
    }

    public function findById(int $id): ?Attendance
    {
        return Attendance::with('user')->find($id);
    }

    public function create(array $data): Attendance
    {
        return Attendance::create($data);
    }

    public function update(int $id, array $data): Attendance
    {
        $attendance = $this->findById($id);
        if ($attendance) {
            $attendance->update($data);
        }
        return $attendance;
    }

    public function delete(int $id): bool
    {
        $attendance = $this->findById($id);
        return $attendance ? $attendance->delete() : false;
    }

    public function getAttendanceByDate(int $userId, $date): ?Attendance
    {
        if ($date instanceof \DateTime) {
            $date = $date->format('Y-m-d');
        }

        return Attendance::where('user_id', $userId)
            ->whereDate('date', $date)
            ->first();
    }

    public function getTodayAttendance(int $userId): ?Attendance
    {
        $today = date('Y-m-d');
        return Attendance::where('user_id', $userId)
            ->whereDate('date', $today)
            ->first();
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

    public function getAttendanceByMonth(int $userId, int $year, int $month): Collection
    {
        return Attendance::where('user_id', $userId)
            ->whereYear('date', $year)
            ->whereMonth('date', $month)
            ->orderBy('date', 'asc')
            ->get();
    }

    public function getDepartmentAttendance(int $departmentId, $date): Collection
    {
        if ($date instanceof \DateTime) {
            $date = $date->format('Y-m-d');
        }

        return Attendance::join('users', 'attendances.user_id', '=', 'users.id')
            ->where('users.department_id', $departmentId)
            ->whereDate('attendances.date', $date)
            ->with('user')
            ->select('attendances.*')
            ->get();
    }
}
