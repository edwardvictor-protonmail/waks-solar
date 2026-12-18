<?php

namespace App\Services\PhoneOtp;

use App\Contracts\PhoneOtpProvider;
use LogicException;

class DevelopmentFakePhoneOtpProvider implements PhoneOtpProvider
{
    public function send(string $phoneNumber, string $code): ?string
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new LogicException('The fake phone OTP provider is only available in local and testing environments.');
        }

        return $code;
    }

    public function name(): string
    {
        return 'development_fake';
    }
}
