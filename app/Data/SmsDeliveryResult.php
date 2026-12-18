<?php

namespace App\Data;

final readonly class SmsDeliveryResult
{
    public function __construct(
        public string $provider,
        public string $status,
        public ?string $reference = null,
        public bool $simulated = false,
    ) {}
}
