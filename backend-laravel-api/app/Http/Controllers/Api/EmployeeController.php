<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Employee\UpdateEmployeeRequest;
use App\Http\Resources\EmployeeResource;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class EmployeeController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = $request->get('per_page', 15);
        $employees = Employee::with('user')
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);

        return response()->json([
            'data' => EmployeeResource::collection($employees),
            'meta' => [
                'total' => $employees->total(),
                'per_page' => $employees->perPage(),
                'current_page' => $employees->currentPage(),
                'last_page' => $employees->lastPage(),
            ]
        ]);
    }

    public function show(int $id): JsonResponse
    {
        $employee = Employee::with('user')->find($id);

        if (!$employee) {
            return response()->json([
                'message' => 'Employee not found'
            ], 404);
        }

        return response()->json([
            'data' => new EmployeeResource($employee)
        ]);
    }

    public function update(UpdateEmployeeRequest $request, int $id): JsonResponse
    {
        $currentUser = Auth::user();
        $employee = Employee::find($id);

        if (!$employee) {
            return response()->json([
                'message' => 'Employee not found'
            ], 404);
        }

        // Check permissions
        $canUpdate = false;

        if ($currentUser->isSuperAdmin() || $currentUser->isHR()) {
            // HR and Superadmin can update any employee
            $canUpdate = true;
        } elseif ($currentUser->employee && $currentUser->employee->id === $id) {
            // Worker can update their own employee data
            $canUpdate = true;
        }

        if (!$canUpdate) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $employee->update($request->validated());

        return response()->json([
            'message' => 'Employee updated successfully',
            'data' => new EmployeeResource($employee->load('user'))
        ]);
    }

    /**
     * Worker updates their own employee profile
     */
    public function updateProfile(UpdateEmployeeRequest $request): JsonResponse
    {
        $user = Auth::user();

        Log::info('Updating profile for user:', [
            'user_id' => $user->id,
            'email' => $user->email
        ]);

        // Cari atau buat employee data
        $employee = Employee::where('user_id', $user->id)->first();

        if (!$employee) {
            Log::warning('Employee data not found for user, creating default...', ['user_id' => $user->id]);
            $employee = $this->createDefaultEmployee($user);
        }

        Log::info('Proceeding to update employee profile:', [
            'employee_id' => $employee->id,
            'employee_number' => $employee->employee_number
        ]);

        // Update employee data
        $validatedData = $request->validated();

        unset($validatedData['employee_number']);
        unset($validatedData['nik']);

        $employee->update($validatedData);

        // Refresh data
        $employee->refresh();

        Log::info('Employee profile updated successfully:', [
            'employee_id' => $employee->id,
            'updated_fields' => array_keys($validatedData)
        ]);

        return response()->json([
            'message' => 'Profile updated successfully',
            'data' => new EmployeeResource($employee->load('user'))
        ]);
    }

    private function createDefaultEmployee($user): Employee
    {
        Log::info('Creating default employee data for user:', [
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name
        ]);

        try {
            $employee = Employee::create([
                'user_id' => $user->id,
                'employee_number' => 'TEMP' . str_pad($user->id, 4, '0', STR_PAD_LEFT),
                'nik' => '-',
                'date_of_birth' => '1990-01-01',
                'place_of_birth' => '-',
                'gender' => 'male',
                'marital_status' => 'single',
                'blood_type' => '-',
                'religion' => '-',
                'emergency_contact' => '-',
                'bank_account_number' => null,
                'bank_name' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            Log::info('Default employee created successfully:', [
                'employee_id' => $employee->id,
                'employee_number' => $employee->employee_number
            ]);

            return $employee;

        } catch (\Exception $e) {
            Log::error('Failed to create default employee:', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            throw $e;
        }
    }

    /**
     * Get current user's employee data
     */
    public function me(): JsonResponse
    {
        $user = Auth::user();

        if (!$user->employee) {
            return response()->json([
                'message' => 'Employee data not found for this user'
            ], 404);
        }

        return response()->json([
            'data' => new EmployeeResource($user->employee->load('user'))
        ]);
    }

    public function search(Request $request): JsonResponse
    {
        $query = $request->get('q', '');
        $perPage = $request->get('per_page', 15);

        $employees = Employee::with('user')
            ->where(function($q) use ($query) {
                $q->where('employee_number', 'like', "%{$query}%")
                  ->orWhere('nik', 'like', "%{$query}%")
                  ->orWhereHas('user', function($userQuery) use ($query) {
                      $userQuery->where('name', 'like', "%{$query}%")
                               ->orWhere('email', 'like', "%{$query}%");
                  });
            })
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);

        return response()->json([
            'data' => EmployeeResource::collection($employees),
            'meta' => [
                'total' => $employees->total(),
                'per_page' => $employees->perPage(),
                'current_page' => $employees->currentPage(),
                'last_page' => $employees->lastPage(),
            ]
        ]);
    }

    public function statistics(): JsonResponse
    {
        $totalEmployees = Employee::count();
        $maleCount = Employee::where('gender', 'male')->count();
        $femaleCount = Employee::where('gender', 'female')->count();

        $maritalStats = Employee::select('marital_status')
            ->selectRaw('count(*) as count')
            ->groupBy('marital_status')
            ->get();

        return response()->json([
            'data' => [
                'total_employees' => $totalEmployees,
                'gender_distribution' => [
                    'male' => $maleCount,
                    'female' => $femaleCount,
                ],
                'marital_status' => $maritalStats,
                'departments' => $this->getDepartmentStats(),
            ]
        ]);
    }

    private function getDepartmentStats(): array
    {
        return \App\Models\User::join('employees', 'users.id', '=', 'employees.user_id')
            ->join('departments', 'users.department_id', '=', 'departments.id')
            ->select('departments.name', \DB::raw('count(*) as count'))
            ->groupBy('departments.id', 'departments.name')
            ->get()
            ->toArray();
    }

    public function getByUserId(int $userId): JsonResponse
    {
        $employee = Employee::where('user_id', $userId)
            ->with('user')
            ->first();

        if (!$employee) {
            return response()->json([
                'message' => 'Employee not found for this user'
            ], 404);
        }

        return response()->json([
            'data' => new EmployeeResource($employee)
        ]);
    }
}
