<?php

namespace App\Enums;

enum StudentPackageStatus: string
{
    case Active = 'active';
    case Exhausted = 'exhausted';
    case Expired = 'expired';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Aktif',
            self::Exhausted => 'Kuota Habis',
            self::Expired => 'Kedaluwarsa',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Exhausted => 'warning',
            self::Expired => 'neutral',
            self::Cancelled => 'danger',
        };
    }
}
