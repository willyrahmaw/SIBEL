<?php

namespace App\Enums;

enum AttendanceStatus: string
{
    case Present = 'present';
    case Late = 'late';
    case Excused = 'excused';
    case Absent = 'absent';

    public function label(): string
    {
        return match ($this) {
            self::Present => 'Hadir',
            self::Late => 'Terlambat',
            self::Excused => 'Izin',
            self::Absent => 'Tidak Hadir',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Present => 'success',
            self::Late => 'warning',
            self::Excused => 'brand',
            self::Absent => 'danger',
        };
    }

    public function deductsQuota(): bool
    {
        return in_array($this, [self::Present, self::Late], true);
    }
}
