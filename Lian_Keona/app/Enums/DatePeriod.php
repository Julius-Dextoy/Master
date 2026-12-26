<?php

namespace App\Enums;

use Carbon\CarbonImmutable;

enum DatePeriod: string
{
    case Today = 'Today';
    case ThisWeek = 'This Week';
    case ThisMonth = 'This Month';

    public function start(): CarbonImmutable
    {
        return match ($this) {
            self::Today => CarbonImmutable::today(),
            self::ThisWeek => CarbonImmutable::today()->startOfWeek(),
            self::ThisMonth => CarbonImmutable::today()->startOfMonth(),
        };
    }
}
