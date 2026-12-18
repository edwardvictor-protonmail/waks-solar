<?php

namespace App\Data\Payments;

use App\Models\PaymentTransaction;

final readonly class PaymentWebhookProcessingResult
{
    public function __construct(
        public PaymentTransaction $transaction,
        public bool $duplicate,
    ) {}
}
