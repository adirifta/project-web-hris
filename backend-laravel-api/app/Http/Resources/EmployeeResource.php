<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EmployeeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'employee_number' => $this->employee_number,
            'nik' => $this->nik,
            'date_of_birth' => $this->date_of_birth?->format('Y-m-d'),
            'date_of_birth_formatted' => $this->date_of_birth?->format('d M Y'),
            'place_of_birth' => $this->place_of_birth,
            'gender' => $this->gender,
            'gender_label' => $this->gender === 'male' ? 'Laki-laki' : 'Perempuan',
            'marital_status' => $this->marital_status,
            'marital_status_label' => ucfirst($this->marital_status),
            'blood_type' => $this->blood_type,
            'religion' => $this->religion,
            'emergency_contact' => $this->emergency_contact,
            'bank_account_number' => $this->bank_account_number,
            'bank_name' => $this->bank_name,
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at->format('Y-m-d H:i:s'),
            'user' => $this->whenLoaded('user', function () {
                return [
                    'id' => $this->user->id,
                    'name' => $this->user->name,
                    'email' => $this->user->email,
                    'phone' => $this->user->phone,
                    'address' => $this->user->address,
                    'role' => $this->user->role,
                    'department' => $this->user->department,
                    'position' => $this->user->position,
                ];
            }),
        ];
    }
}
