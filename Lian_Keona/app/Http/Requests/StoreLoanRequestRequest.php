<?php

namespace App\Http\Requests;

use App\Models\Borrower;
use App\Models\Collector;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLoanRequestRequest extends FormRequest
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
            'borrower_id' => ['required', 'integer', Rule::exists(Borrower::class, 'id')->whereNull('archived_at')],
            'collector_id' => ['nullable', 'integer', Rule::exists(Collector::class, 'id')->whereNull('archived_at')],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:100', 'max:9999999'],
            'interest_rate' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:100'],
            'term_weeks' => ['required', 'integer', 'min:1', 'max:52'],
            'start_date' => ['required', 'date_format:Y-m-d'],
        ];
    }
}
