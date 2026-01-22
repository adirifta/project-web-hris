<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_number',
        'user_id',
        'nik',
        'date_of_birth',
        'place_of_birth',
        'gender',
        'marital_status',
        'blood_type',
        'religion',
        'emergency_contact',
        'bank_account_number',
        'bank_name'
    ];

    protected $casts = [
        'date_of_birth' => 'date',
    ];

    public function user()
    {
        return $this->hasOne(User::class);
    }
}
