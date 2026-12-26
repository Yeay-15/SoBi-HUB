<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Qris = 'qris';
    case Transfer = 'transfer';
    case Ewallet = 'ewallet';
    case Cash = 'cash';

    public function label(): string
    {
        return match ($this) {
            self::Qris => 'QRIS',
            self::Transfer => 'Transfer',
            self::Ewallet => 'E-Wallet',
            self::Cash => 'Tunai',
        };
    }
}
