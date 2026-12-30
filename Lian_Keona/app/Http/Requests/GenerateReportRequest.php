<?php

namespace App\Http\Requests;

use App\Enums\ReportType;
use App\Models\Collector;
use App\Models\Report;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GenerateReportRequest extends FormRequest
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
            'type' => ['required', Rule::enum(ReportType::class)],
            'date_from' => ['required', 'date_format:Y-m-d'],
            'date_to' => ['required', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'loan_status' => ['nullable', Rule::in(Report::LOAN_STATUSES)],
            'channel' => ['nullable', Rule::in(Report::CHANNELS)],
            'collector_id' => ['nullable', 'integer', Rule::exists(Collector::class, 'id')],
            'format' => ['required', Rule::in(Report::FORMATS)],
        ];
    }

    /**
     * The choices to store. Filters that the report type does not use are left out.
     *
     * @return array<string, mixed>
     */
    public function choices(): array
    {
        $type = ReportType::from($this->validated('type'));

        return $this->safe()->only(['type', 'date_from', 'date_to', 'format', ...$type->filters()]);
    }
}
