<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PayrollResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'payroll_number' => $this->payroll_number,
            'period_start' => $this->period_start->format('Y-m-d'),
            'period_end' => $this->period_end->format('Y-m-d'),
            'period_formatted' => $this->period_formatted,
            'basic_salary' => (float) $this->basic_salary,
            'allowances' => (float) $this->allowances,
            'deductions' => (float) $this->deductions,
            'overtime_pay' => (float) $this->overtime_pay,
            'bonus' => (float) $this->bonus,
            'tax' => (float) $this->tax,
            'insurance' => (float) $this->insurance,
            'net_salary' => (float) $this->net_salary,
            'net_salary_formatted' => $this->net_salary_formatted,
            'total_income' => (float) $this->total_income,
            'total_deductions' => (float) $this->total_deductions,
            'status' => $this->status,
            'status_label' => ucfirst($this->status),
            'payment_date' => $this->payment_date?->format('Y-m-d'),
            'notes' => $this->notes,
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
            'approved_at' => $this->approved_at?->format('Y-m-d H:i:s'),
            'user' => $this->whenLoaded('user', function () {
                return [
                    'id' => $this->user->id,
                    'name' => $this->user->name,
                    'email' => $this->user->email,
                    'employee' => $this->user->employee ? [
                        'employee_number' => $this->user->employee->employee_number,
                    ] : null,
                ];
            }),
            'approver' => $this->whenLoaded('approver', function () {
                return [
                    'id' => $this->approver->id,
                    'name' => $this->approver->name,
                ];
            }),
        ];
    }
}
