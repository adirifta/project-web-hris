<?php

namespace App\Http\Requests\Department;

use Illuminate\Foundation\Http\FormRequest;

class UpdateDepartmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $departmentId = $this->route('department')->id ?? $this->route('id');

        return [
            'code' => 'sometimes|string|max:10|unique:departments,code,' . $departmentId,
            'name' => 'sometimes|string|max:100|unique:departments,name,' . $departmentId,
            'description' => 'nullable|string|max:500',
            'manager_id' => 'nullable|exists:users,id',
        ];
    }
}
