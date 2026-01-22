<?php

namespace App\Http\Requests\Leave;

use Illuminate\Foundation\Http\FormRequest;
use Carbon\Carbon;

class StoreLeaveRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $today = now()->toDateString();

        return [
            'type' => 'required|in:annual,sick,personal,maternity,paternity',
            'start_date' => 'required|date|after_or_equal:' . $today,
            'end_date' => 'required|date|after_or_equal:start_date',
            'reason' => 'required|string|max:1000',
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            if ($this->start_date && $this->end_date) {
                $startDate = Carbon::parse($this->start_date);
                $endDate = Carbon::parse($this->end_date);
                $totalDays = $startDate->diffInDays($endDate) + 1;

                if ($totalDays > 30) {
                    $validator->errors()->add('end_date', 'Leave cannot exceed 30 days');
                }
            }
        });
    }
}
