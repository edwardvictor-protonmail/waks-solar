<?php

namespace App\Services\Sms;

use App\Contracts\SmsProvider;
use App\Data\SmsDeliveryResult;
use LogicException;
use Illuminate\Support\Str;

class DevelopmentFakeSmsProvider implements SmsProvider
{
    public function send(string $phoneNumber, string $message): SmsDeliveryResult
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new LogicException('The fake SMS provider is only available in local and testing environments.');
        }

        return new SmsDeliveryResult(
            provider: $this->name(),
            status: 'simulated',
            reference: 'SIM-SMS-'.Str::upper((string) Str::ulid()),
            simulated: true,
        );
    }

    public function name(): string
    {
        return 'development_fake';
    }
}
