<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\DepartmentController;
use App\Http\Controllers\Api\PositionController;
use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\LeaveController;
use App\Http\Controllers\Api\ReimbursementController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\EmployeeController;
use App\Http\Controllers\Api\PayrollController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Public routes
    Route::post('/login', [AuthController::class, 'login']);

    // Protected routes
    Route::middleware('auth:sanctum')->group(function () {
        // Auth
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);

        // Users - HR & Super Admin only
        Route::middleware('role:hr,superadmin')->group(function () {
            Route::apiResource('users', UserController::class);
            Route::get('/users/role/{role}', [UserController::class, 'getByRole']);
        });

        // Departments - HR & Super Admin only
        Route::middleware('role:hr,superadmin')->group(function () {
            Route::apiResource('departments', DepartmentController::class);
        });

        // Positions - HR & Super Admin only
        Route::middleware('role:hr,superadmin')->group(function () {
            Route::apiResource('positions', PositionController::class);
        });

        // Employees - Data pribadi karyawan
        Route::prefix('employees')->group(function () {
            // All authenticated users can see their own employee data
            Route::get('/me', [EmployeeController::class, 'me']);

            // Worker can update their own employee data (harus sebelum route dengan {id})
            Route::middleware('role:worker')->group(function () {
                Route::put('/profile', [EmployeeController::class, 'updateProfile']);
            });

            // HR, Finance, Superadmin routes
            Route::middleware('role:hr,finance,superadmin')->group(function () {
                Route::get('/', [EmployeeController::class, 'index']);
                Route::get('/search', [EmployeeController::class, 'search']);
                Route::get('/statistics', [EmployeeController::class, 'statistics']);
                Route::get('/user/{userId}', [EmployeeController::class, 'getByUserId']);
                Route::get('/{id}', [EmployeeController::class, 'show']);
                Route::put('/{id}', [EmployeeController::class, 'update']);
            });
        });

        // Attendance
        Route::prefix('attendance')->group(function () {
            // Worker routes
            Route::middleware('role:worker')->group(function () {
                Route::post('/check-in', [AttendanceController::class, 'checkIn']);
                Route::post('/check-out', [AttendanceController::class, 'checkOut']);
                Route::get('/my-attendance', [AttendanceController::class, 'myAttendance']);
                Route::get('/today-status', [AttendanceController::class, 'todayStatus']);
            });

            // HR/Superadmin routes
            Route::middleware('role:hr,superadmin')->group(function () {
                Route::get('/', [AttendanceController::class, 'index']);
                Route::get('/user/{userId}', [AttendanceController::class, 'userAttendance']);
                Route::get('/department/{departmentId}', [AttendanceController::class, 'departmentAttendance']);
                Route::get('/summary/{userId}', [AttendanceController::class, 'attendanceSummary']);
            });
        });

        // Leaves
        Route::prefix('leaves')->group(function () {
            // Worker routes - semua authenticated user bisa akses
            Route::get('/my-leaves', [LeaveController::class, 'myLeaves']);
            Route::post('/', [LeaveController::class, 'store']);
            Route::put('/{id}/cancel', [LeaveController::class, 'cancel']);

            // HR/Superadmin routes
            Route::middleware('role:hr,superadmin')->group(function () {
                Route::get('/', [LeaveController::class, 'index']);
                Route::get('/pending', [LeaveController::class, 'pendingLeaves']);
                Route::get('/{id}', [LeaveController::class, 'show']);
                Route::put('/{id}/approve', [LeaveController::class, 'approve']);
                Route::put('/{id}/reject', [LeaveController::class, 'reject']);
                Route::get('/user/{userId}', [LeaveController::class, 'userLeaves']);
            });
        });

        // Reimbursements
        Route::prefix('reimbursements')->group(function () {
            // Worker routes - semua authenticated user bisa akses
            Route::get('/my-reimbursements', [ReimbursementController::class, 'myReimbursements']);
            Route::post('/', [ReimbursementController::class, 'store']);
            Route::post('/{id}/upload-receipt', [ReimbursementController::class, 'uploadReceipt']);

            // Finance routes
            Route::middleware('role:finance,superadmin')->group(function () {
                Route::get('/', [ReimbursementController::class, 'index']);
                Route::get('/pending', [ReimbursementController::class, 'pendingReimbursements']);
                Route::get('/{id}', [ReimbursementController::class, 'show']);
                Route::put('/{id}/approve', [ReimbursementController::class, 'approve']);
                Route::put('/{id}/reject', [ReimbursementController::class, 'reject']);
                Route::put('/{id}/mark-paid', [ReimbursementController::class, 'markAsPaid']);
                Route::get('/user/{userId}', [ReimbursementController::class, 'userReimbursements']);
            });
        });

        // Payrolls
        Route::prefix('payrolls')->group(function () {
            // Worker routes - hanya bisa melihat payroll mereka sendiri
            Route::middleware('auth:sanctum')->group(function () {
                Route::get('/my-payrolls', [PayrollController::class, 'myPayrolls']);
                
                // Download PDF slip
                Route::get('/{id}/slip-pdf', [PayrollController::class, 'downloadSlip']);
                Route::get('/{id}/slip-view', [PayrollController::class, 'viewSlip']);

                // Keep existing JSON endpoint
                Route::get('/{id}/slip', [PayrollController::class, 'slipData']);
            });

            // HR, Finance, Superadmin routes
            Route::middleware(['auth:sanctum', 'role:hr,finance,superadmin'])->group(function () {
                Route::get('/', [PayrollController::class, 'index']);
                Route::post('/', [PayrollController::class, 'store']);
                Route::get('/summary', [PayrollController::class, 'summary']);
                Route::post('/generate/{userId}', [PayrollController::class, 'generateForUser']);

                Route::prefix('{id}')->group(function () {
                    Route::get('/', [PayrollController::class, 'show']);
                    Route::put('/', [PayrollController::class, 'update']);
                    Route::delete('/', [PayrollController::class, 'destroy']);
                    Route::put('/approve', [PayrollController::class, 'approve']);
                    Route::put('/mark-paid', [PayrollController::class, 'markAsPaid']);
                });
            });
        });

        // Dashboard - All authenticated users
        Route::prefix('dashboard')->group(function () {
            Route::get('/stats', [DashboardController::class, 'stats']);
            Route::get('/recent-activities', [DashboardController::class, 'recentActivities']);
        });
    });
});
