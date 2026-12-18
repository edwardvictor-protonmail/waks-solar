<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case UNKNOWN = 'unknown';
    case BANK_TRANSFER = 'bank_transfer';
    case CARD = 'card';
    case WALLET = 'wallet';
    case SANDBOX = 'sandbox';

    public function label(): string
    {
        return match ($this) {
            self::UNKNOWN => 'Not specified',
            self::BANK_TRANSFER => 'Bank transfer',
            self::CARD => 'Debit or credit card',
            self::WALLET => 'Digital wallet',
            self::SANDBOX => 'Sandbox simulation',
        };
    }
}
