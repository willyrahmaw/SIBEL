<?php

namespace App\Enums;

enum AssignmentStatus: string
{
    case Assigned = 'assigned';
    case Submitted = 'submitted';
    case Reviewed = 'reviewed';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Assigned => 'Diberikan',
            self::Submitted => 'Dikumpulkan',
            self::Reviewed => 'Sudah Diperiksa',
            self::Completed => 'Selesai',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Assigned => 'warning',
            self::Submitted => 'brand',
            self::Reviewed => 'brand',
            self::Completed => 'success',
        };
    }
}
