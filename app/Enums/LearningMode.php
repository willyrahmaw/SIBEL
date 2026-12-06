<?php

namespace App\Enums;

enum LearningMode: string
{
    case Offline = 'offline';
    case Online = 'online';
    case Hybrid = 'hybrid';

    public function label(): string
    {
        return match ($this) {
            self::Offline => 'Offline (Tatap Muka)',
            self::Online => 'Online (Daring)',
            self::Hybrid => 'Offline & Online',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::Offline => 'Offline',
            self::Online => 'Online',
            self::Hybrid => 'Hybrid',
        };
    }
}
