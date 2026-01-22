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

    public function update(int $id, array $data): bool
    {
        $user = $this->findById($id);

        if (!$user) {
            return false;
        }

        if (isset($data['password']) && $data['password']) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        return $user->update($data);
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
}
