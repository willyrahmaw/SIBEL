<?php

namespace App\Enums;

enum AccountStatus: string
{
    case PendingActivation = 'pending_activation';
    case Active = 'active';
    case Inactive = 'inactive';

    public function label(): string
    {
        return match ($this) {
            self::PendingActivation => 'Menunggu Aktivasi',
            self::Active => 'Aktif',
            self::Inactive => 'Dinonaktifkan',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::PendingActivation => 'warning',
            self::Active => 'success',
            self::Inactive => 'danger',
        };
    }
}
