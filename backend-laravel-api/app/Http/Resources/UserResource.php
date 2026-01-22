<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role->value,
            'role_label' => $this->role->label(),
            'phone' => $this->phone,
            'address' => $this->address,
            'join_date' => $this->join_date?->format('Y-m-d'),
            'salary' => $this->salary,
            'is_active' => $this->is_active,
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at->format('Y-m-d H:i:s'),
            'department' => $this->whenLoaded('department', function () {
                return [
                    'id' => $this->department->id,
                    'name' => $this->department->name,
                    'code' => $this->department->code,
                ];
            }),
            'position' => $this->whenLoaded('position', function () {
                return [
                    'id' => $this->position->id,
                    'name' => $this->position->name,
                    'code' => $this->position->code,
                    'level' => $this->position->level,
                ];
            }),
            'employee' => $this->whenLoaded('employee', function () {
                return [
                    'employee_number' => $this->employee->employee_number,
                    'nik' => $this->employee->nik,
                    'date_of_birth' => $this->employee->date_of_birth?->format('Y-m-d'),
                    'gender' => $this->employee->gender,
                    'marital_status' => $this->employee->marital_status,
                ];
            }),
        ];
    }
}
