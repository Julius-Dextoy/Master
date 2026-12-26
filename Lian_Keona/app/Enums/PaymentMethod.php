<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Counter = 'counter';
    case CounterGcash = 'counter-gcash';
    case Collector = 'collector';
    case Online = 'online';

    public function label(): string
    {
        return match ($this) {
            self::Counter => 'Cash (Over the Counter)',
            self::CounterGcash => 'GCash (Over the Counter)',
            self::Collector => 'Collector',
            self::Online => 'Online',
        };
    }

    /**
     * @return list<self>
     */
    public static function atCounter(): array
    {
        return [self::Counter, self::CounterGcash];
    }
}
