<?php

namespace App\Enums;

enum InvoiceStatus: string
{
    case Draft = 'draft';
    case Unpaid = 'unpaid';
    case AwaitingVerification = 'awaiting_verification';
    case PartiallyPaid = 'partially_paid';
    case Paid = 'paid';
    case Overdue = 'overdue';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Unpaid => 'Menunggu Pembayaran',
            self::AwaitingVerification => 'Menunggu Verifikasi',
            self::PartiallyPaid => 'Dibayar Sebagian',
            self::Paid => 'Lunas',
            self::Overdue => 'Terlambat',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Draft => 'neutral',
            self::Unpaid => 'warning',
            self::AwaitingVerification => 'brand',
            self::PartiallyPaid => 'brand',
            self::Paid => 'success',
            self::Overdue => 'danger',
            self::Cancelled => 'neutral',
        };
    }

    public function isPayable(): bool
    {
        return in_array($this, [
            self::Unpaid,
            self::AwaitingVerification,
            self::PartiallyPaid,
            self::Overdue,
        ], true);
    }
}
