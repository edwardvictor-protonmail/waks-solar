<?php

namespace App\Contracts;

use App\Data\SmsDeliveryResult;

interface SmsProvider
{
    public function send(string $phoneNumber, string $message): SmsDeliveryResult;

    public function name(): string;
}
