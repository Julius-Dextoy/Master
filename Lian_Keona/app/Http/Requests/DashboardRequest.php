<?php

namespace App\Http\Requests;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

class DashboardRequest extends FormRequest
{
    private const MAX_WEEKS = 12;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        $latest = rescue(
            fn (): string => CarbonImmutable::parse($this->string('from')->toString())->addWeeks(self::MAX_WEEKS)->toDateString(),
            '9999-12-31',
            false,
        );

        return [
            'from' => ['nullable', 'required_with:to', 'date_format:Y-m-d'],
            'to' => ['nullable', 'required_with:from', 'date_format:Y-m-d', 'after_or_equal:from', 'before:'.$latest],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['to.before' => 'Choose a period of '.self::MAX_WEEKS.' weeks or less.'];
    }

    /**
     * @return array{CarbonImmutable, CarbonImmutable}
     */
    public function period(): array
    {
        $from = $this->validated('from');
        $to = $this->validated('to');

        if ($from === null || $to === null) {
            return [CarbonImmutable::today()->startOfMonth(), CarbonImmutable::today()->endOfMonth()->startOfDay()];
        }

        return [CarbonImmutable::parse($from), CarbonImmutable::parse($to)];
    }
}
