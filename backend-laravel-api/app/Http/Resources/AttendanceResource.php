<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttendanceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $checkInTime = $this->check_in ? date('H:i', strtotime($this->check_in)) : null;
        $checkOutTime = $this->check_out ? date('H:i', strtotime($this->check_out)) : null;

        return [
            'id' => $this->id,
            'date' => $this->date ? $this->date->format('Y-m-d') : null,
            'date_formatted' => $this->date ? $this->date->format('d M Y') : null,
            'check_in' => $checkInTime,
            'check_out' => $checkOutTime,
            'check_in_raw' => $this->check_in,
            'check_out_raw' => $this->check_out,
            'status' => $this->status,
            'status_label' => ucfirst($this->status),
            'late_minutes' => $this->late_minutes,
            'overtime_minutes' => $this->overtime_minutes,
            'notes' => $this->notes,
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
            'user' => $this->whenLoaded('user', function () {
                return [
                    'id' => $this->user->id,
                    'name' => $this->user->name,
                    'email' => $this->user->email,
                    'employee_id' => $this->user->employee_id,
                    'department' => $this->user->department ? $this->user->department->name : null,
                    'position' => $this->user->position ? $this->user->position->name : null,
                ];
            }),
        ];
    }
}
