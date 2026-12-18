<?php

namespace App\Services\Payments;

use App\Contracts\Payments\PaymentGateway;
use App\Data\Payments\PaymentVerification;
use App\Data\Payments\PaymentWebhook;
use App\Data\Payments\PaymentWebhookProcessingResult;
use App\Enums\PaymentTransactionStatus;
use App\Enums\ShareholderApplicationStatus;
use App\Exceptions\Payments\InvalidPaymentSignatureException;
use App\Exceptions\Payments\PaymentProcessingConflictException;
use App\Models\PaymentProviderEvent;
use App\Models\PaymentTransaction;
use App\Models\ShareholderApplication;
use App\Services\ShareholderNotificationDelivery;
use App\Services\ShareholderApplicationStatusService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class PaymentWebhookProcessor
{
    public function __construct(
        private readonly PaymentGateway $gateway,
        private readonly PaymentTransactionStatusService $transactionStatuses,
        private readonly ShareholderApplicationStatusService $applicationStatuses,
    ) {}

    public function process(string $provider, string $rawPayload, ?string $signature): PaymentWebhookProcessingResult
    {
        if ($provider !== $this->gateway->name()) {
            throw new ModelNotFoundException('The requested payment provider is not configured.');
        }

        if (! $this->gateway->verifyWebhook($rawPayload, $signature)) {
            throw new InvalidPaymentSignatureException('The payment webhook signature is invalid.');
        }

        $webhook = $this->gateway->parseWebhook($rawPayload);
        $duplicate = $this->findDuplicate($provider, $webhook);

        if ($duplicate !== null) {
            return new PaymentWebhookProcessingResult($duplicate, true);
        }

        $transaction = PaymentTransaction::query()
            ->where('provider', $provider)
            ->where('reference', $webhook->transactionReference)
            ->where('provider_reference', $webhook->providerReference)
            ->firstOrFail();

        $verification = $this->gateway->verifyPayment($webhook);

        try {
            return DB::transaction(function () use ($provider, $webhook, $transaction, $verification): PaymentWebhookProcessingResult {
                $lockedTransaction = PaymentTransaction::query()
                    ->lockForUpdate()
                    ->findOrFail($transaction->id);

                $duplicate = $this->findDuplicate($provider, $webhook);

                if ($duplicate !== null) {
                    if ($duplicate->id !== $lockedTransaction->id) {
                        throw new PaymentProcessingConflictException('The provider reused an event reference for another transaction.');
                    }

                    return new PaymentWebhookProcessingResult($duplicate, true);
                }

                $matches = $this->transactionStatuses->verifiedDetailsMatch($lockedTransaction, $verification)
                    && $webhook->amountKobo === $lockedTransaction->amount_kobo
                    && $webhook->currency === $lockedTransaction->currency
                    && $webhook->status === $verification->status;

                $applicationStatus = ShareholderApplication::query()
                    ->whereKey($lockedTransaction->shareholder_application_id)
                    ->value('status');
                $targetStatus = $this->targetStatus(
                    $lockedTransaction,
                    $webhook,
                    $verification,
                    $matches,
                    $applicationStatus,
                );
                $wasSuccessful = in_array($lockedTransaction->status, [
                    PaymentTransactionStatus::SUCCESSFUL->value,
                    'confirmed',
                ], true);
                $event = PaymentProviderEvent::create([
                    'payment_transaction_id' => $lockedTransaction->id,
                    'provider' => $provider,
                    'event_reference' => $webhook->eventReference,
                    'event_type' => 'payment.status_changed',
                    'signature_verified' => true,
                    'safe_metadata' => [
                        'transaction_reference' => $webhook->transactionReference,
                        'provider_reference' => $webhook->providerReference,
                        'reported_status' => $webhook->status->value,
                        'amount_kobo' => $webhook->amountKobo,
                        'currency' => $webhook->currency,
                        'provider_verified' => $verification->verified,
                        'verified_status' => $verification->status->value,
                        'verified_amount_kobo' => $verification->amountKobo,
                        'verified_currency' => $verification->currency,
                        'verification_matches' => $matches,
                        'review_reason' => $this->reviewReason(
                            $lockedTransaction,
                            $webhook,
                            $verification,
                            $matches,
                            $targetStatus,
                        ),
                    ],
                    'received_at' => now(),
                ]);

                $note = $matches
                    ? 'Payment status verified by the configured provider.'
                    : 'Provider verification did not match the transaction; manual review is required.';

                if ($targetStatus === PaymentTransactionStatus::UNDER_REVIEW && $matches) {
                    $note = 'The provider event conflicts with the current transaction state; manual review is required.';
                }

                $updatedTransaction = $this->transactionStatuses->transition(
                    $lockedTransaction,
                    $targetStatus,
                    $event,
                    note: $note,
                );

                $this->updateApplicationStatus($updatedTransaction, $targetStatus);

                if ($targetStatus === PaymentTransactionStatus::SUCCESSFUL && ! $wasSuccessful) {
                    $application = ShareholderApplication::query()
                        ->with('shareholderProfile.user')
                        ->findOrFail($updatedTransaction->shareholder_application_id);
                    app(ShareholderNotificationDelivery::class)->notify(
                        $application->shareholderProfile->user,
                        'Payment verified',
                        'Your payment has been verified by the payment provider and is awaiting administrator review.',
                        ['type' => 'application', 'reference' => $application->reference],
                    );
                }

                return new PaymentWebhookProcessingResult($updatedTransaction->refresh(), false);
            });
        } catch (UniqueConstraintViolationException $exception) {
            $duplicate = $this->findDuplicate($provider, $webhook);

            if ($duplicate !== null && $duplicate->id === $transaction->id) {
                return new PaymentWebhookProcessingResult($duplicate, true);
            }

            throw $exception;
        }
    }

    private function findDuplicate(string $provider, PaymentWebhook $webhook): ?PaymentTransaction
    {
        $event = PaymentProviderEvent::query()
            ->where('provider', $provider)
            ->where('event_reference', $webhook->eventReference)
            ->with('paymentTransaction')
            ->first();

        if ($event === null) {
            return null;
        }

        if ($event->paymentTransaction->reference !== $webhook->transactionReference
            || $event->paymentTransaction->provider_reference !== $webhook->providerReference) {
            throw new PaymentProcessingConflictException('The provider reused an event reference for another transaction.');
        }

        return $event->paymentTransaction;
    }

    private function targetStatus(
        PaymentTransaction $transaction,
        PaymentWebhook $webhook,
        PaymentVerification $verification,
        bool $matches,
        ?string $applicationStatus,
    ): PaymentTransactionStatus {
        if (! $matches) {
            return PaymentTransactionStatus::UNDER_REVIEW;
        }

        $currentStatus = $transaction->status === 'confirmed'
            ? PaymentTransactionStatus::SUCCESSFUL
            : PaymentTransactionStatus::tryFrom($transaction->status);

        if ($currentStatus === null) {
            return PaymentTransactionStatus::UNDER_REVIEW;
        }

        if (in_array($webhook->status, [PaymentTransactionStatus::REFUNDED, PaymentTransactionStatus::REVERSED], true)) {
            $hasPriorVerifiedSuccess = $transaction->verified_at !== null && $transaction->confirmed_at !== null;
            $wasPreviouslySettled = in_array($currentStatus, [
                PaymentTransactionStatus::SUCCESSFUL,
                PaymentTransactionStatus::UNDER_REVIEW,
            ], true) || $currentStatus === $webhook->status;

            if (! $hasPriorVerifiedSuccess || ! $wasPreviouslySettled
                || (in_array($currentStatus, [PaymentTransactionStatus::REFUNDED, PaymentTransactionStatus::REVERSED], true)
                    && $currentStatus !== $webhook->status)) {
                return PaymentTransactionStatus::UNDER_REVIEW;
            }
        }

        if ($webhook->status === PaymentTransactionStatus::SUCCESSFUL
            && $currentStatus !== PaymentTransactionStatus::SUCCESSFUL
            && ($currentStatus === PaymentTransactionStatus::FAILED
                || $applicationStatus !== ShareholderApplicationStatus::AWAITING_PAYMENT)) {
            return PaymentTransactionStatus::UNDER_REVIEW;
        }

        if ($webhook->status === PaymentTransactionStatus::FAILED
            && in_array($currentStatus, [
                PaymentTransactionStatus::SUCCESSFUL,
                PaymentTransactionStatus::REFUNDED,
                PaymentTransactionStatus::REVERSED,
            ], true)) {
            return PaymentTransactionStatus::UNDER_REVIEW;
        }

        return $verification->status;
    }

    private function updateApplicationStatus(
        PaymentTransaction $transaction,
        PaymentTransactionStatus $targetStatus,
    ): void {
        $application = ShareholderApplication::query()
            ->lockForUpdate()
            ->findOrFail($transaction->shareholder_application_id);

        if ($targetStatus === PaymentTransactionStatus::SUCCESSFUL) {
            if ($application->status === ShareholderApplicationStatus::AWAITING_PAYMENT) {
                $application = $this->applicationStatuses->transition(
                    $application,
                    ShareholderApplicationStatus::PAYMENT_RECEIVED,
                    note: 'A provider-verified payment was received.',
                );
            }

            if ($application->status === ShareholderApplicationStatus::PAYMENT_RECEIVED) {
                $this->applicationStatuses->transition(
                    $application,
                    ShareholderApplicationStatus::AWAITING_ADMIN_REVIEW,
                    note: 'Payment verification is complete; administrator review is required.',
                );
            }

        }

        if (in_array($targetStatus, [PaymentTransactionStatus::REFUNDED, PaymentTransactionStatus::REVERSED], true)
            && in_array($application->status, [
                ShareholderApplicationStatus::PAYMENT_APPROVED,
                ShareholderApplicationStatus::OWNERSHIP_PENDING,
            ], true)) {
            $this->applicationStatuses->transition(
                $application,
                ShareholderApplicationStatus::AWAITING_ADMIN_REVIEW,
                note: 'A payment refund or reversal requires administrator review.',
            );
        }
    }

    private function reviewReason(
        PaymentTransaction $transaction,
        PaymentWebhook $webhook,
        PaymentVerification $verification,
        bool $matches,
        PaymentTransactionStatus $targetStatus,
    ): ?string {
        if (! $verification->verified) {
            return 'provider_verification_failed';
        }

        if (! hash_equals($transaction->provider_reference ?? '', $verification->providerReference)
            || $webhook->providerReference !== $verification->providerReference) {
            return 'provider_reference_mismatch';
        }

        if ($transaction->amount_kobo !== $verification->amountKobo
            || $webhook->amountKobo !== $verification->amountKobo) {
            return 'amount_mismatch';
        }

        if ($transaction->currency !== $verification->currency
            || $webhook->currency !== $verification->currency) {
            return 'currency_mismatch';
        }

        if ($webhook->status !== $verification->status) {
            return 'status_mismatch';
        }

        return $targetStatus === PaymentTransactionStatus::UNDER_REVIEW || ! $matches
            ? 'transaction_state_conflict'
            : null;
    }
}
