<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PositionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'description' => $this->description,
            'level' => $this->level,
            'salary_range_min' => $this->salary_range_min ? (float) $this->salary_range_min : null,
            'salary_range_max' => $this->salary_range_max ? (float) $this->salary_range_max : null,
            'total_employees' => $this->whenLoaded('users', function () {
                return $this->users->count();
            }),
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at->format('Y-m-d H:i:s'),
        ];
    }
}
