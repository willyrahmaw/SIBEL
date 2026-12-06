<?php

namespace App\Enums;

enum SessionStatus: string
{
    case Scheduled = 'scheduled';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Missed = 'missed';

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Dijadwalkan',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
            self::Missed => 'Tidak Terlaksana',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Scheduled => 'brand',
            self::Completed => 'success',
            self::Cancelled => 'neutral',
            self::Missed => 'danger',
        };
    }
}
