<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use App\Models\Loan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CounterPaymentRequest extends FormRequest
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
            'loan_id' => ['required', 'integer', Rule::exists(Loan::class, 'id')->whereNull('archived_at')],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01'],
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'payment_method' => ['required', Rule::in(array_column(PaymentMethod::atCounter(), 'value'))],
            'receipt' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'remarks' => ['nullable', 'string', 'max:250'],
            'submission_key' => ['required', 'uuid'],
        ];
    }
}
