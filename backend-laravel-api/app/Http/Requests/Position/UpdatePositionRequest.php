<?php

namespace App\Http\Requests\Position;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePositionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $positionId = $this->route('position')->id ?? $this->route('id');

        return [
            'code' => 'sometimes|string|max:10|unique:positions,code,' . $positionId,
            'name' => 'sometimes|string|max:100|unique:positions,name,' . $positionId,
            'description' => 'nullable|string|max:500',
            'level' => 'sometimes|integer|min:1|max:10',
            'salary_range_min' => 'nullable|numeric|min:0',
            'salary_range_max' => 'nullable|numeric|min:0|gte:salary_range_min',
        ];
    }
}
