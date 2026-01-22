<?php

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;
use App\Enums\UserRole;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'role' => 'required|in:' . implode(',', array_column(UserRole::cases(), 'value')),
            'department_id' => 'nullable|exists:departments,id',
            'position_id' => 'nullable|exists:positions,id',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:500',
            'join_date' => 'required|date',
            'salary' => 'nullable|numeric|min:0',
            'is_active' => 'boolean',

            // Employee data
            'employee_number' => 'required|string|unique:employees,employee_number',
            'nik' => 'required|string|unique:employees,nik|size:16',
            'date_of_birth' => 'required|date',
            'place_of_birth' => 'required|string',
            'gender' => 'required|in:male,female',
            'marital_status' => 'required|in:single,married,divorced,widowed',
            'blood_type' => 'nullable|string|max:5',
            // 'religion' => 'required|string',
            // 'emergency_contact' => 'required|string',
            'bank_account_number' => 'nullable|string',
            'bank_name' => 'nullable|string',
        ];
    }
}
