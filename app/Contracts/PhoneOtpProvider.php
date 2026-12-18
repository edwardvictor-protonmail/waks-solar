<?php

namespace App\Contracts;

interface PhoneOtpProvider
{
    public function send(string $phoneNumber, string $code): ?string;

    public function name(): string;
}
