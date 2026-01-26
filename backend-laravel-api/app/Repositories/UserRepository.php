<?php

namespace App\Repositories;

use App\Interfaces\UserRepositoryInterface;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Hash;

class UserRepository implements UserRepositoryInterface
{
    public function getAll(): Collection
    {
        return User::with(['department', 'position', 'employee'])->get();
    }

    public function getPaginated(int $perPage = 15): LengthAwarePaginator
    {
        return User::with(['department', 'position', 'employee'])
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);
    }

    public function findById(int $id): ?User
    {
        return User::with(['department', 'position', 'employee'])->find($id);
    }

    public function create(array $data): User
    {
        if (isset($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        }

        return User::create($data);
    }

    public function update(int $id, array $data): User
    {
        $user = $this->findById($id);

        if (!$user) {
            throw new \Exception("User not found");
        }

        if (isset($data['password']) && $data['password']) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $user->update($data);
        return $user;
    }

    public function delete(int $id): bool
    {
        $user = $this->findById($id);

        if (!$user) {
            return false;
        }

        return $user->delete();
    }

    public function filterByRole(string $role): Collection
    {
        return User::where('role', $role)
            ->with(['department', 'position', 'employee'])
            ->get();
    }

    public function getUsersWithDetails(): Collection
    {
        return User::with([
            'department',
            'position',
            'employee',
            'attendances' => function ($query) {
                $query->whereMonth('date', now()->month);
            },
            'leaves' => function ($query) {
                $query->whereYear('start_date', now()->year);
            }
        ])->get();
    }

    public function filter(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        $query = User::with(['department', 'position', 'employee']);

        // Filter berdasarkan search (nama, email, atau employee_number dari relasi employee)
        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('email', 'LIKE', "%{$search}%");
            });
        }

        // Filter berdasarkan role
        if (!empty($filters['role'])) {
            $query->where('role', $filters['role']);
        }

        // Filter berdasarkan department_id
        if (!empty($filters['department_id'])) {
            $query->where('department_id', $filters['department_id']);
        }

        // Filter berdasarkan status - karena di schema Anda pakai is_active (boolean)
        if (!empty($filters['status'])) {
            if ($filters['status'] === 'active') {
                $query->where('is_active', 1);
            } elseif ($filters['status'] === 'inactive') {
                $query->where('is_active', 0);
            }
        }

        // Filter tambahan berdasarkan gender dari employee
        if (!empty($filters['gender'])) {
            $query->whereHas('employee', function ($q) use ($filters) {
                $q->where('gender', $filters['gender']);
            });
        }

        // Filter tambahan berdasarkan marital_status dari employee
        if (!empty($filters['marital_status'])) {
            $query->whereHas('employee', function ($q) use ($filters) {
                $q->where('marital_status', $filters['marital_status']);
            });
        }

        return $query->orderBy('created_at', 'desc')->paginate($perPage);
    }
}
