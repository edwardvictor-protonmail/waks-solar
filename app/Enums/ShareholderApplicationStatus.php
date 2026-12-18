<?php

namespace App\Enums;

final class ShareholderApplicationStatus
{
    public const DRAFT = 'draft';

    public const SUBMITTED = 'submitted';

    public const AWAITING_PAYMENT = 'awaiting_payment';

    public const PAYMENT_RECEIVED = 'payment_received';

    public const AWAITING_ADMIN_REVIEW = 'awaiting_admin_review';

    public const PAYMENT_APPROVED = 'payment_approved';

    public const OWNERSHIP_PENDING = 'ownership_pending';

    public const OWNERSHIP_APPROVED = 'ownership_approved';

    public const REJECTED = 'rejected';

    public const CANCELLED = 'cancelled';

    public const LABELS = [
        self::DRAFT => 'Draft',
        self::SUBMITTED => 'Submitted',
        self::AWAITING_PAYMENT => 'Awaiting payment',
        self::PAYMENT_RECEIVED => 'Payment received',
        self::AWAITING_ADMIN_REVIEW => 'Awaiting administrator review',
        self::PAYMENT_APPROVED => 'Payment approved',
        self::OWNERSHIP_PENDING => 'Ownership pending',
        self::OWNERSHIP_APPROVED => 'Ownership approved',
        self::REJECTED => 'Rejected',
        self::CANCELLED => 'Cancelled',
    ];

    public const ACTIVE = [
        self::DRAFT,
        self::SUBMITTED,
        self::AWAITING_PAYMENT,
        self::PAYMENT_RECEIVED,
        self::AWAITING_ADMIN_REVIEW,
        self::PAYMENT_APPROVED,
        self::OWNERSHIP_PENDING,
    ];

    public static function label(string $status): string
    {
        return self::LABELS[$status] ?? 'Unknown status';
    }

    public static function transitions(): array
    {
        return [
            self::DRAFT => [self::SUBMITTED, self::CANCELLED],
            self::SUBMITTED => [self::AWAITING_PAYMENT, self::REJECTED, self::CANCELLED],
            self::AWAITING_PAYMENT => [self::PAYMENT_RECEIVED, self::REJECTED, self::CANCELLED],
            self::PAYMENT_RECEIVED => [self::AWAITING_ADMIN_REVIEW, self::REJECTED],
            self::AWAITING_ADMIN_REVIEW => [self::PAYMENT_APPROVED, self::REJECTED],
            self::PAYMENT_APPROVED => [self::AWAITING_ADMIN_REVIEW, self::OWNERSHIP_PENDING],
            self::OWNERSHIP_PENDING => [self::AWAITING_ADMIN_REVIEW, self::OWNERSHIP_APPROVED, self::REJECTED],
            self::OWNERSHIP_APPROVED => [],
            self::REJECTED => [],
            self::CANCELLED => [],
        ];
    }
}
