<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'value'])]
class Setting extends Model
{
    /** Values that apply until the Super Admin saves another one. Switches are stored as 1 or 0. */
    public const DEFAULTS = [
        'system_name' => 'LIKRONA Lending System',
        'organization_name' => 'LIKRONA Financial Services',
        'address' => "Brgy. Poblacion, Municipality, Province\nPhilippines",
        'contact_number' => '+62 912 345 6789',
        'email' => 'support@likrona.com',
        'max_renewals' => '3',
        'interest_rate' => '5.00',
        'notify_due' => '1',
        'notify_payment' => '1',
        'notify_new_user' => '1',
        'min_password_length' => '8',
        'session_timeout' => '120',
        'allow_multiple_login' => '1',
        'reminder_days' => '3',
        'overdue_days' => '1',
        'remind_borrower' => '1',
        'remind_staff' => '1',
        'remind_owner' => '1',
    ];

    protected $table = 'tbl_settings';

    public static function read(string $name): string
    {
        return self::where('name', $name)->value('value') ?? self::DEFAULTS[$name];
    }

    public static function isOn(string $name): bool
    {
        return self::read($name) === '1';
    }

    /**
     * @return array<string, string>
     */
    public static function values(): array
    {
        return [...self::DEFAULTS, ...self::whereIn('name', array_keys(self::DEFAULTS))->pluck('value', 'name')->all()];
    }

    /**
     * @param  array<string, bool|int|float|string>  $values
     */
    public static function saveValues(array $values): void
    {
        foreach ($values as $name => $value) {
            self::updateOrCreate(['name' => $name], ['value' => is_bool($value) ? ($value ? '1' : '0') : (string) $value]);
        }
    }

    /**
     * An unpaid payment is overdue when its due date is before this day (FR-053).
     */
    public static function overdueBefore(): CarbonImmutable
    {
        return CarbonImmutable::today()->subDays((int) self::read('overdue_days') - 1);
    }
}
