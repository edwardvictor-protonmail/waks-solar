<?php

namespace App\Services\Payments;

use App\Contracts\Payments\PaymentGateway;
use App\Contracts\Payments\SandboxPaymentSimulator;
use App\Data\Payments\PaymentInitiation;
use App\Data\Payments\PaymentVerification;
use App\Data\Payments\PaymentWebhook;
use App\Data\Payments\SignedPaymentWebhook;
use App\Enums\PaymentTransactionStatus;
use App\Exceptions\Payments\PaymentGatewayUnavailableException;
use App\Models\PaymentTransaction;

class UnconfiguredPaymentGateway implements PaymentGateway, SandboxPaymentSimulator
{
    public function name(): string
    {
        return 'unconfigured';
    }

    public function isSandbox(): bool
    {
        return false;
    }

    public function initiate(PaymentTransaction $transaction): PaymentInitiation
    {
        throw new PaymentGatewayUnavailableException('No payment gateway has been selected and configured.');
    }

    public function verifyWebhook(string $rawPayload, ?string $signature): bool
    {
        return false;
    }

    public function parseWebhook(string $rawPayload): PaymentWebhook
    {
        throw new PaymentGatewayUnavailableException('No payment gateway has been selected and configured.');
    }

    public function verifyPayment(PaymentWebhook $webhook): PaymentVerification
    {
        throw new PaymentGatewayUnavailableException('No payment gateway has been selected and configured.');
    }

    public function simulate(
        PaymentTransaction $transaction,
        PaymentTransactionStatus $outcome,
    ): SignedPaymentWebhook {
        throw new PaymentGatewayUnavailableException('Sandbox payment simulation is not available in this environment.');
    }
}
