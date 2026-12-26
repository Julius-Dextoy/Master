<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CollectorPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'loan_id' => ['required', 'integer', 'exists:tbl_loans,id'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01'],
            'submission_key' => ['required', 'uuid'],
        ];
    }
}
