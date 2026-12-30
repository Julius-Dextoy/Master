<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CollectorPaymentRequest extends FormRequest
{
    /** How long a payment may wait on a phone without a connection (SRS 3.5.2). */
    private const OFFLINE_DAYS = 30;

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
            'collected_on' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today', 'after_or_equal:'.today()->subDays(self::OFFLINE_DAYS)->toDateString()],
            'submission_key' => ['required', 'uuid'],
        ];
    }
}
