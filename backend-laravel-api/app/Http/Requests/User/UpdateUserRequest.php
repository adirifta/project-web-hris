<?php

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;
use App\Enums\UserRole;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $userId = $this->route('user') ?? $this->route('id');

        return [
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|unique:users,email,' . $userId,
            'password' => 'sometimes|string|min:8|confirmed',
            'role' => 'sometimes|in:' . implode(',', array_column(UserRole::cases(), 'value')),
            'department_id' => 'nullable|exists:departments,id',
            'position_id' => 'nullable|exists:positions,id',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:500',
            'join_date' => 'sometimes|date',
            'salary' => 'nullable|numeric|min:0',
            'is_active' => 'boolean',
        ];
    }
}
