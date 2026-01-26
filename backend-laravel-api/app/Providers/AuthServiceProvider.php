<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;
use App\Models\User;
use App\Models\Employee;
use App\Models\Attendance;
use App\Models\Leave;
use App\Models\Reimbursement;
use App\Policies\UserPolicy;
use App\Policies\EmployeePolicy;
use App\Policies\AttendancePolicy;
use App\Policies\LeavePolicy;
use App\Policies\ReimbursementPolicy;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        Reimbursement::class => ReimbursementPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        $this->registerPolicies();

        // Define additional gates
        Gate::define('view-dashboard', function (User $user) {
            return true; // All authenticated users can view dashboard
        });

        Gate::define('manage-departments', function (User $user) {
            return $user->canManageDepartments();
        });

        Gate::define('manage-positions', function (User $user) {
            return $user->canManagePositions();
        });

        Gate::define('view-reports', function (User $user) {
            return $user->canViewAllAttendances() || $user->canViewAllLeaves() || $user->canViewAllReimbursements();
        });
    }
}
