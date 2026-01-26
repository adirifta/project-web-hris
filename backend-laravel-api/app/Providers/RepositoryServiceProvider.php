<?php

namespace App\Providers;

use App\Interfaces\UserRepositoryInterface;
use App\Repositories\UserRepository;
use App\Interfaces\AttendanceRepositoryInterface;
use App\Repositories\AttendanceRepository;
use App\Interfaces\LeaveRepositoryInterface;
use App\Interfaces\PayrollRepositoryInterface;
use App\Repositories\LeaveRepository;
use App\Interfaces\ReimbursementRepositoryInterface;
use App\Repositories\PayrollRepository;
use App\Repositories\ReimbursementRepository;
use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(UserRepositoryInterface::class, UserRepository::class);
        $this->app->bind(AttendanceRepositoryInterface::class, AttendanceRepository::class);
        $this->app->bind(LeaveRepositoryInterface::class, LeaveRepository::class);
        $this->app->bind(ReimbursementRepositoryInterface::class, ReimbursementRepository::class);
        $this->app->bind(PayrollRepositoryInterface::class, PayrollRepository::class);
    }

    public function boot(): void
    {
        //
    }
}
