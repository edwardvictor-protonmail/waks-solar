<?php

namespace App\Data;

use App\Models\OwnershipRecord;

final readonly class OwnershipReviewResult
{
    public function __construct(
        public string $applicationStatus,
        public int $approvalsRecorded,
        public int $approvalsRequired,
        public ?OwnershipRecord $ownershipRecord,
    ) {}
}
