<?php

namespace App\Http\Requests;

use App\Models\Collector;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewLoanRequestRequest extends FormRequest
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
            'decision' => ['required', Rule::in(['approve', 'reject'])],
            'collector_id' => ['exclude_unless:decision,approve', 'required', 'integer', Rule::exists(Collector::class, 'id')->whereNull('archived_at')],
            'start_date' => ['exclude_unless:decision,approve', 'required', 'date_format:Y-m-d'],
            'remarks' => ['exclude_unless:decision,reject', 'required', 'string', 'max:250'],
        ];
    }
}
