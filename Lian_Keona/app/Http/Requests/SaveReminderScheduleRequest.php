<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveReminderScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'reminder_days' => ['required', 'integer', 'min:1', 'max:30'],
            'overdue_days' => ['required', 'integer', 'min:1', 'max:30'],
        ];
    }

    /**
     * @return array<string, bool|int|string>
     */
    public function settings(): array
    {
        return [
            ...$this->validated(),
            'remind_borrower' => $this->boolean('remind_borrower'),
            'remind_staff' => $this->boolean('remind_staff'),
            'remind_owner' => $this->boolean('remind_owner'),
        ];
    }
}
