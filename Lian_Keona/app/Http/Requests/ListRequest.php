<?php

namespace App\Http\Requests;

use App\Enums\DatePeriod;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListRequest extends FormRequest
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
            'search' => ['nullable', 'string', 'max:100'],
            'area' => ['nullable', 'string', 'max:250'],
            'role' => ['nullable', 'string', 'max:250'],
            'collector' => ['nullable', 'string', 'max:250'],
            'status' => ['nullable', 'string', 'max:20'],
            'date' => ['nullable', Rule::enum(DatePeriod::class)],
        ];
    }

    public function since(): ?CarbonImmutable
    {
        return DatePeriod::tryFrom((string) $this->validated('date'))?->start();
    }
}
