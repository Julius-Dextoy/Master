<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Every card of the System Settings page is saved on its own.
 */
class SaveSettingsRequest extends FormRequest
{
    public const SESSION_TIMEOUTS = [30, 60, 120];

    private const SECTIONS = ['general', 'application', 'notifications', 'security'];

    private const SWITCHES = [
        'notifications' => ['notify_due', 'notify_payment', 'notify_new_user'],
        'security' => ['allow_multiple_login'],
    ];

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
            'section' => ['required', Rule::in(self::SECTIONS)],
            ...match ($this->input('section')) {
                'general' => [
                    'system_name' => ['required', 'string', 'max:100'],
                    'organization_name' => ['required', 'string', 'max:100'],
                    'address' => ['required', 'string', 'max:250'],
                    'contact_number' => ['required', 'string', 'regex:/^\+?[0-9 ()-]{7,20}$/'],
                    'email' => ['required', 'email', 'max:250'],
                ],
                'application' => [
                    'max_renewals' => ['required', 'integer', 'min:0', 'max:100'],
                    'interest_rate' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:100'],
                ],
                'security' => [
                    'min_password_length' => ['required', 'integer', 'min:8', 'max:64'],
                    'session_timeout' => ['required', 'integer', Rule::in(self::SESSION_TIMEOUTS)],
                ],
                default => [],
            },
        ];
    }

    /**
     * An unchecked switch is not sent by the browser, so it is read as off.
     *
     * @return array<string, bool|int|float|string>
     */
    public function settings(): array
    {
        $values = $this->safe()->except('section');

        foreach (self::SWITCHES[$this->validated('section')] ?? [] as $name) {
            $values[$name] = $this->boolean($name);
        }

        return $values;
    }
}
