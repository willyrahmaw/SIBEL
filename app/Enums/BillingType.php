<?php

namespace App\Enums;

enum BillingType: string
{
    case PackageQuota = 'package_quota';
    case PerSession = 'per_session';

    public function label(): string
    {
        return match ($this) {
            self::PackageQuota => 'Paket Kuota Sesi',
            self::PerSession => 'Bayar per Sesi',
        };
    }
}
