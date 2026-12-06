<?php

namespace App\Enums;

enum UserRole: string
{
    case Tutor = 'tutor';
    case Parent = 'parent';

    public function label(): string
    {
        return match ($this) {
            self::Tutor => 'Tutor',
            self::Parent => 'Wali Murid',
        };
    }

    public function dashboardRoute(): string
    {
        return match ($this) {
            self::Tutor => 'tutor.dashboard',
            self::Parent => 'parent.dashboard',
        };
    }
}
