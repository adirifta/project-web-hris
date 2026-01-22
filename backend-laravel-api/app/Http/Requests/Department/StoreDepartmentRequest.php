<?php

namespace App\Http\Requests\Department;

use Illuminate\Foundation\Http\FormRequest;

class StoreDepartmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'code' => 'required|string|max:10|unique:departments,code',
            'name' => 'required|string|max:100|unique:departments,name',
            'description' => 'nullable|string|max:500',
            'manager_id' => 'nullable|exists:users,id',
        ];
    }
}
