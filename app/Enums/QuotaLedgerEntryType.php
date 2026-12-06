<?php

namespace App\Enums;

enum QuotaLedgerEntryType: string
{
    case InitialGrant = 'initial_grant';
    case SessionDeduction = 'session_deduction';
    case ManualAdjustment = 'manual_adjustment';
    case RefundReversal = 'refund_reversal';

    public function label(): string
    {
        return match ($this) {
            self::InitialGrant => 'Kuota Awal',
            self::SessionDeduction => 'Pemakaian Sesi',
            self::ManualAdjustment => 'Penyesuaian Manual',
            self::RefundReversal => 'Pengembalian Kuota',
        };
    }
}
