<?php

namespace App\Data\Payments;

final readonly class PaymentInitiation
{
    public function __construct(
        public string $providerReference,
        public string $paymentMethod,
        public ?string $checkoutUrl = null,
    ) {}
}
