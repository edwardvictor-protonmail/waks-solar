<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;

final class MoneyAmount
{
    public static function toKobo(string $amount): int
    {
        $amount = trim($amount);

        if (! preg_match('/^(?:0|[1-9]\d{0,15})(?:\.\d{1,2})?$/D', $amount)) {
            throw ValidationException::withMessages([
                'amount' => 'Enter a positive amount with no more than two decimal places.',
            ]);
        }

        [$naira, $kobo] = array_pad(explode('.', $amount, 2), 2, '');
        $amountKobo = ((int) $naira * 100) + (int) str_pad($kobo, 2, '0');

        if ($amountKobo < 1) {
            throw ValidationException::withMessages([
                'amount' => 'The amount must be greater than zero.',
            ]);
        }

        return $amountKobo;
    }

    public static function fromKobo(int $amountKobo): string
    {
        return intdiv($amountKobo, 100).'.'.str_pad((string) ($amountKobo % 100), 2, '0', STR_PAD_LEFT);
    }
}
