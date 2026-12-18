<?php

namespace App\Data\Payments;

final readonly class SignedPaymentWebhook
{
    public function __construct(
        public string $payload,
        public string $signature,
    ) {}
}
