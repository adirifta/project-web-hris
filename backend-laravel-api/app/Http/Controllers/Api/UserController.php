<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function __construct(
        private UserService $userService
    ){}

    public function index(Request $request): JsonResponse
    {
        $perPage = $request->get('per_page', 15);

        $filters = [
            'search' => $request->get('search'),
            'role' => $request->get('role'),
            'department_id' => $request->get('department_id'),
            'status' => $request->get('status'),
        ];

        // Jika ada filter, gunakan method filterUsers
        if ($this->hasFilters($filters)) {
            $users = $this->userService->filterUsers($filters, $perPage);
        } else {
            $users = $this->userService->getPaginatedUsers($perPage);
        }

        return response()->json([
            'data' => UserResource::collection($users),
            'meta' => [
                'total' => $users->total(),
                'per_page' => $users->perPage(),
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
            ]
        ]);
    }

    public function filter(Request $request): JsonResponse
    {
        $request->validate([
            'search' => 'nullable|string|max:255',
            'role' => 'nullable|string',
            'department_id' => 'nullable|integer|exists:departments,id',
            'status' => 'nullable|string|in:active,inactive',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $perPage = $request->get('per_page', 15);

        $filters = [
            'search' => $request->get('search'),
            'role' => $request->get('role'),
            'department_id' => $request->get('department_id'),
            'status' => $request->get('status'),
        ];

        $users = $this->userService->filterUsers($filters, $perPage);

        return response()->json([
            'data' => UserResource::collection($users),
            'meta' => [
                'total' => $users->total(),
                'per_page' => $users->perPage(),
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
                'filters_applied' => array_filter($filters)
            ]
        ]);
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $user = $this->userService->createUser($request->validated());

        return response()->json([
            'message' => 'User created successfully',
            'data' => new UserResource($user)
        ], 201);
    }

    public function show(int $id): JsonResponse
    {
        $user = $this->userService->getUserById($id);

        if (!$user) {
            return response()->json([
                'message' => 'User not found'
            ], 404);
        }

        return response()->json([
            'data' => new UserResource($user)
        ]);
    }

    public function update(UpdateUserRequest $request, int $id): JsonResponse
    {
        $user = $this->userService->getUserById($id);

        if (!$user) {
            return response()->json([
                'message' => 'User not found'
            ], 404);
        }

        $user = $this->userService->updateUser($id, $request->validated());

        return response()->json([
            'message' => 'User updated successfully',
            'data' => new UserResource($user),
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $deleted = $this->userService->deleteUser($id);

        if (!$deleted) {
            return response()->json([
                'message' => 'User not found'
            ], 404);
        }

        return response()->json([
            'message' => 'User deleted successfully'
        ]);
    }

    public function getByRole(string $role): JsonResponse
    {
        $users = $this->userService->getUsersByRole($role);

        return response()->json([
            'data' => UserResource::collection($users)
        ]);
    }

    private function hasFilters(array $filters): bool
    {
        return !empty(array_filter($filters, function($value) {
            return $value !== null && $value !== '';
        }));
    }
}
