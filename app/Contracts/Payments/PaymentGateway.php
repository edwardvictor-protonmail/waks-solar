<?php

namespace App\Contracts\Payments;

use App\Data\Payments\PaymentInitiation;
use App\Data\Payments\PaymentVerification;
use App\Data\Payments\PaymentWebhook;
use App\Models\PaymentTransaction;

interface PaymentGateway
{
    public function name(): string;

    public function isSandbox(): bool;

    public function initiate(PaymentTransaction $transaction): PaymentInitiation;

    public function verifyWebhook(string $rawPayload, ?string $signature): bool;

    public function parseWebhook(string $rawPayload): PaymentWebhook;

    public function verifyPayment(PaymentWebhook $webhook): PaymentVerification;
}
