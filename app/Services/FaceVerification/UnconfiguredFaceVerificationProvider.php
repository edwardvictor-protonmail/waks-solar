<?php

namespace App\Services\FaceVerification;

use App\Contracts\FaceVerificationProvider;
use App\Models\ShareholderProfile;

class UnconfiguredFaceVerificationProvider implements FaceVerificationProvider
{
    public function name(): string
    {
        return 'unconfigured';
    }

    public function isConfigured(): bool
    {
        return false;
    }

    public function start(ShareholderProfile $profile): array
    {
        return [
            'status' => 'unavailable',
            'provider' => $this->name(),
            'provider_reference' => null,
        ];
    }

    public function status(ShareholderProfile $profile): string
    {
        return 'unavailable';
    }
}
