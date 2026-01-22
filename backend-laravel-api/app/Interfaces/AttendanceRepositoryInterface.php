<?php

namespace App\Interfaces;

use App\Models\Attendance;
use Illuminate\Database\Eloquent\Collection;
use Carbon\Carbon;

interface AttendanceRepositoryInterface
{
    public function getAll(): Collection;
    public function findById(int $id): ?Attendance;
    public function create(array $data): Attendance;
    public function update(int $id, array $data): Attendance;
    public function delete(int $id): bool;
    public function getAttendanceByDate(int $userId, Carbon $date): ?Attendance;
    public function getTodayAttendance(int $userId): ?Attendance;
    public function getUserAttendanceHistory(int $userId, array $filters): Collection;
    public function getAttendanceByMonth(int $userId, int $year, int $month): Collection;
    public function getDepartmentAttendance(int $departmentId, Carbon $date): Collection;
}
