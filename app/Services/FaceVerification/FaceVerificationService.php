<?php

namespace App\Services\FaceVerification;

use App\Contracts\FaceVerificationProvider;
use App\Models\IdentityVerification;
use App\Models\ShareholderProfile;

class FaceVerificationService
{
    public function __construct(private readonly FaceVerificationProvider $provider) {}

    public function status(ShareholderProfile $profile): string
    {
        $verification = $profile->identityVerifications()->latest('id')->first();

        if (! $verification) {
            return 'not_started';
        }

        return $verification->face_verification_status ?: 'unavailable';
    }

    public function providerName(): string
    {
        return $this->provider->name();
    }

    public function isConfigured(): bool
    {
        return $this->provider->isConfigured();
    }

    public function start(ShareholderProfile $profile): IdentityVerification
    {
        $verification = $profile->identityVerifications()->latest('id')->first();

        if (! $verification) {
            $verification = $profile->identityVerifications()->create([
                'verification_type' => 'face',
                'status' => 'pending',
                'consent_recorded_at' => null,
                'face_verification_status' => 'unavailable',
            ]);
        }

        $result = $this->provider->start($profile);
        $verification->update([
            'provider' => $result['provider'],
            'provider_reference' => $result['provider_reference'],
            'face_verification_status' => $result['status'],
        ]);

        return $verification->refresh();
    }
}
