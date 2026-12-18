<?php

namespace App\Enums;

enum PaymentTransactionStatus: string
{
    case PENDING = 'pending';
    case SUCCESSFUL = 'successful';
    case FAILED = 'failed';
    case UNDER_REVIEW = 'under_review';
    case REFUNDED = 'refunded';
    case REVERSED = 'reversed';

    public function label(bool $sandbox = false): string
    {
        $label = match ($this) {
            self::PENDING => 'Pending',
            self::SUCCESSFUL => 'Successful / verified',
            self::FAILED => 'Failed',
            self::UNDER_REVIEW => 'Under review',
            self::REFUNDED => 'Refunded',
            self::REVERSED => 'Reversed',
        };

        return $sandbox ? $label.' (sandbox)' : $label;
    }

    /**
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::PENDING => [self::SUCCESSFUL, self::FAILED, self::UNDER_REVIEW],
            self::SUCCESSFUL => [self::UNDER_REVIEW, self::REFUNDED, self::REVERSED],
            self::FAILED => [self::UNDER_REVIEW],
            self::UNDER_REVIEW => [self::SUCCESSFUL, self::FAILED, self::REFUNDED, self::REVERSED],
            self::REFUNDED, self::REVERSED => [self::UNDER_REVIEW],
        };
    }
}
