<?php

namespace App\Contracts;

use App\Models\ShareholderProfile;

interface FaceVerificationProvider
{
    public function name(): string;

    public function isConfigured(): bool;

    public function start(ShareholderProfile $profile): array;

    public function status(ShareholderProfile $profile): string;
}
