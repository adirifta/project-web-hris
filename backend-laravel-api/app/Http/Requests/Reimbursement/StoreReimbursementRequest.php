<?php

namespace App\Http\Requests\Reimbursement;

use Illuminate\Foundation\Http\FormRequest;

class StoreReimbursementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => 'required|in:transportation,meal,accommodation,medical,other',
            'date' => 'required|date',
            'amount' => 'required|numeric|min:1000|max:10000000',
            'description' => 'required|string|max:1000',
            'receipt' => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ];
    }
}
