<?php

namespace App\Data\Payments;

use App\Enums\PaymentTransactionStatus;

final readonly class PaymentVerification
{
    public function __construct(
        public bool $verified,
        public string $providerReference,
        public PaymentTransactionStatus $status,
        public int $amountKobo,
        public string $currency,
    ) {}
}
