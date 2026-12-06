<?php

namespace App\Enums;

enum ScheduleType: string
{
    case OneTime = 'one_time';
    case Recurring = 'recurring';

    public function label(): string
    {
        return match ($this) {
            self::OneTime => 'Satu Kali',
            self::Recurring => 'Berulang Mingguan',
        };
    }
}
