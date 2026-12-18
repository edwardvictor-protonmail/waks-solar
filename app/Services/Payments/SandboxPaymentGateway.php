<?php

namespace App\Services\Payments;

use App\Contracts\Payments\PaymentGateway;
use App\Contracts\Payments\SandboxPaymentSimulator;
use App\Data\Payments\PaymentInitiation;
use App\Data\Payments\PaymentVerification;
use App\Data\Payments\PaymentWebhook;
use App\Data\Payments\SignedPaymentWebhook;
use App\Enums\PaymentMethod;
use App\Enums\PaymentTransactionStatus;
use App\Exceptions\Payments\InvalidPaymentWebhookException;
use App\Exceptions\Payments\PaymentGatewayUnavailableException;
use App\Models\PaymentTransaction;
use Illuminate\Support\Str;
use JsonException;

class SandboxPaymentGateway implements PaymentGateway, SandboxPaymentSimulator
{
    public function name(): string
    {
        return 'sandbox';
    }

    public function isSandbox(): bool
    {
        return true;
    }

    public function initiate(PaymentTransaction $transaction): PaymentInitiation
    {
        return new PaymentInitiation(
            providerReference: 'SBX-'.Str::upper((string) Str::ulid()),
            paymentMethod: PaymentMethod::SANDBOX->value,
        );
    }

    public function verifyWebhook(string $rawPayload, ?string $signature): bool
    {
        $secret = $this->webhookSecret();

        if ($secret === null || $signature === null || $signature === '') {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $rawPayload, $secret), $signature);
    }

    public function parseWebhook(string $rawPayload): PaymentWebhook
    {
        try {
            $payload = json_decode($rawPayload, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new InvalidPaymentWebhookException('The payment event payload is not valid JSON.', previous: $exception);
        }

        if (! is_array($payload)
            || ! is_string($payload['event_reference'] ?? null)
            || ! is_string($payload['transaction_reference'] ?? null)
            || ! is_string($payload['provider_reference'] ?? null)
            || ! is_string($payload['status'] ?? null)
            || ! is_int($payload['amount_kobo'] ?? null)
            || ! is_string($payload['currency'] ?? null)
            || $payload['event_reference'] === ''
            || strlen($payload['event_reference']) > 160
            || $payload['transaction_reference'] === ''
            || strlen($payload['transaction_reference']) > 80
            || $payload['provider_reference'] === ''
            || strlen($payload['provider_reference']) > 255
            || $payload['amount_kobo'] < 0
            || ! preg_match('/^[A-Z]{3}$/', $payload['currency'])) {
            throw new InvalidPaymentWebhookException('The payment event payload is missing valid transaction fields.');
        }

        $status = PaymentTransactionStatus::tryFrom($payload['status']);

        if ($status === null || $status === PaymentTransactionStatus::PENDING) {
            throw new InvalidPaymentWebhookException('The payment event status is invalid.');
        }

        return new PaymentWebhook(
            eventReference: $payload['event_reference'],
            transactionReference: $payload['transaction_reference'],
            providerReference: $payload['provider_reference'],
            status: $status,
            amountKobo: $payload['amount_kobo'],
            currency: $payload['currency'],
        );
    }

    public function verifyPayment(PaymentWebhook $webhook): PaymentVerification
    {
        return new PaymentVerification(
            verified: true,
            providerReference: $webhook->providerReference,
            status: $webhook->status,
            amountKobo: $webhook->amountKobo,
            currency: $webhook->currency,
        );
    }

    public function simulate(
        PaymentTransaction $transaction,
        PaymentTransactionStatus $outcome,
    ): SignedPaymentWebhook {
        if (! in_array($outcome, [
            PaymentTransactionStatus::SUCCESSFUL,
            PaymentTransactionStatus::FAILED,
            PaymentTransactionStatus::UNDER_REVIEW,
            PaymentTransactionStatus::REFUNDED,
            PaymentTransactionStatus::REVERSED,
        ], true)) {
            throw new InvalidPaymentWebhookException('The requested sandbox outcome is not supported.');
        }

        $secret = $this->webhookSecret();

        if ($secret === null) {
            throw new PaymentGatewayUnavailableException('The sandbox webhook signing key is not configured.');
        }

        $payload = json_encode([
            'event_reference' => 'SBX-EVT-'.Str::upper((string) Str::ulid()),
            'transaction_reference' => $transaction->reference,
            'provider_reference' => $transaction->provider_reference,
            'status' => $outcome->value,
            'amount_kobo' => $transaction->amount_kobo,
            'currency' => $transaction->currency,
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);

        return new SignedPaymentWebhook(
            payload: $payload,
            signature: hash_hmac('sha256', $payload, $secret),
        );
    }

    private function webhookSecret(): ?string
    {
        $secret = config('payments.sandbox.webhook_secret');

        return is_string($secret) && strlen($secret) >= 32 ? $secret : null;
    }
}
