<?php

namespace App\Enums;

enum LoanStatus: string
{
    case Active = 'Active';
    case Due = 'Due';
    case Overdue = 'Overdue';
    case FullyPaid = 'Fully Paid';

    public function colorClass(): string
    {
        return match ($this) {
            self::Active, self::FullyPaid => 'lk-green',
            self::Due, self::Overdue => 'lk-red',
        };
    }
}
