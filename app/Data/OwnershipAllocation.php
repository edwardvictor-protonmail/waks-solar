<?php

namespace App\Data;

final readonly class OwnershipAllocation
{
    public function __construct(
        public ?string $units,
        public ?string $percentage,
    ) {}
}
