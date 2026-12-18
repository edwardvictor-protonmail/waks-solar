<?php

namespace App\Services\PhoneOtp;

use App\Contracts\PhoneOtpProvider;
use App\Exceptions\PhoneOtpUnavailableException;

class UnconfiguredPhoneOtpProvider implements PhoneOtpProvider
{
    public function send(string $phoneNumber, string $code): ?string
    {
        throw new PhoneOtpUnavailableException('Phone verification is unavailable until an approved SMS provider is configured.');
    }

    public function name(): string
    {
        return 'unconfigured';
    }
}
