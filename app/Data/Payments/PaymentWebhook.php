<?php

namespace App\Data\Payments;

use App\Enums\PaymentTransactionStatus;

final readonly class PaymentWebhook
{
    public function __construct(
        public string $eventReference,
        public string $transactionReference,
        public string $providerReference,
        public PaymentTransactionStatus $status,
        public int $amountKobo,
        public string $currency,
    ) {}
}
