<?php

namespace App\Services\Sms;

use App\Contracts\SmsProvider;
use App\Data\SmsDeliveryResult;
use App\Exceptions\SmsProviderUnavailableException;

class UnconfiguredSmsProvider implements SmsProvider
{
    public function send(string $phoneNumber, string $message): SmsDeliveryResult
    {
        throw new SmsProviderUnavailableException('SMS delivery is unavailable until an approved provider is configured.');
    }

    public function name(): string
    {
        return 'unconfigured';
    }
}
