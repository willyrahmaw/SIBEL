<?php

namespace App\Enums;

enum ExpenseCategory: string
{
    case Transport = 'transport';
    case Materials = 'materials';
    case InternetSoftware = 'internet_software';
    case Equipment = 'equipment';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Transport => 'Transportasi',
            self::Materials => 'Materi & Modul',
            self::InternetSoftware => 'Internet & Aplikasi',
            self::Equipment => 'Peralatan Mengajar',
            self::Other => 'Lainnya',
        };
    }
}
