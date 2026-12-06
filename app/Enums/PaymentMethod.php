<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Transfer = 'transfer';
    case Qris = 'qris';
    case Cash = 'cash';
    case Ewallet = 'ewallet';
    case DoitGateway = 'doit_gateway';

    public function label(): string
    {
        return match ($this) {
            self::Transfer => 'Transfer Bank',
            self::Qris => 'QRIS',
            self::Cash => 'Tunai',
            self::Ewallet => 'E-Wallet',
            self::DoitGateway => 'Doit.id (Otomatis)',
        };
    }
}
