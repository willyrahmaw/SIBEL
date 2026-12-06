<?php

namespace App\Enums;

enum RescheduleRequestType: string
{
    case Reschedule = 'reschedule';
    case Excuse = 'excuse';

    public function label(): string
    {
        return match ($this) {
            self::Reschedule => 'Ubah Jadwal (Reschedule)',
            self::Excuse => 'Izin Tidak Hadir',
        };
    }
}
