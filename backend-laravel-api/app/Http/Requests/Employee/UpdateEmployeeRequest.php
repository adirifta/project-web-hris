<?php

namespace App\Http\Requests\Employee;

use Illuminate\Foundation\Http\FormRequest;

class UpdateEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $employeeId = $this->route('employee') ?? $this->route('id');

        return [
            'employee_number' => 'sometimes|string|max:50|unique:employees,employee_number,' . $employeeId,
            'nik' => 'sometimes|string|size:16|unique:employees,nik,' . $employeeId,
            'date_of_birth' => 'sometimes|date',
            'place_of_birth' => 'sometimes|string|max:100',
            'gender' => 'sometimes|in:male,female',
            'marital_status' => 'sometimes|in:single,married,divorced,widowed',
            'blood_type' => 'nullable|string|max:5',
            // 'religion' => 'sometimes|string|max:50',
            'emergency_contact' => 'sometimes|string|max:20',
            'bank_account_number' => 'nullable|string|max:50',
            'bank_name' => 'nullable|string|max:100',
        ];
    }

    public function messages(): array
    {
        return [
            'nik.size' => 'NIK harus 16 digit',
            'gender.in' => 'Jenis kelamin harus male atau female',
            'marital_status.in' => 'Status pernikahan harus: single, married, divorced, widowed',
        ];
    }
}
