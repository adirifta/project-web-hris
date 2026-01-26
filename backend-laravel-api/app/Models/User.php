<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use App\Enums\UserRole;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'department_id',
        'position_id',
        'phone',
        'address',
        'join_date',
        'salary',
        'is_active'
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
     protected $casts = [
        'role' => UserRole::class,
        'join_date' => 'date',
        'is_active' => 'boolean',
        'password' => 'hashed',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function position()
    {
        return $this->belongsTo(Position::class);
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    public function leaves()
    {
        return $this->hasMany(Leave::class);
    }

    public function reimbursements()
    {
        return $this->hasMany(Reimbursement::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === UserRole::SUPERADMIN;
    }

    public function isHR(): bool
    {
        return $this->role === UserRole::HR;
    }

    public function isFinance(): bool
    {
        return $this->role === UserRole::FINANCE;
    }

    public function isWorker(): bool
    {
        return $this->role === UserRole::WORKER;
    }

     /**
     * Check if user can manage other users
     */
    public function canManageUsers(): bool
    {
        return $this->isSuperAdmin() || $this->isHR();
    }


    /**
     * Check if user can manage departments
     */
    public function canManageDepartments(): bool
    {
        return $this->isSuperAdmin() || $this->isHR();
    }

    /**
     * Check if user can manage positions
     */
    public function canManagePositions(): bool
    {
        return $this->isSuperAdmin() || $this->isHR();
    }

    /**
     * Check if user can approve leaves
     */
    public function canApproveLeaves(): bool
    {
        return $this->isSuperAdmin() || $this->isHR();
    }

    /**
     * Check if user can approve reimbursements
     */
    public function canApproveReimbursements(): bool
    {
        return $this->isSuperAdmin() || $this->isFinance();
    }

    /**
     * Check if user can view all attendances
     */
    public function canViewAllAttendances(): bool
    {
        return $this->isSuperAdmin() || $this->isHR();
    }

    /**
     * Check if user can view all leaves
     */
    public function canViewAllLeaves(): bool
    {
        return $this->isSuperAdmin() || $this->isHR();
    }

    /**
     * Check if user can view all reimbursements
     */
    public function canViewAllReimbursements(): bool
    {
        return $this->isSuperAdmin() || $this->isHR() || $this->isFinance();
    }
}
