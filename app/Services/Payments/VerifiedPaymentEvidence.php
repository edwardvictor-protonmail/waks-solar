<?php

namespace App\Services\Payments;

use App\Models\PaymentTransaction;
use App\Models\ShareholderApplication;

class VerifiedPaymentEvidence
{
    public function isVerifiedFor(
        PaymentTransaction $payment,
        ShareholderApplication $application,
        bool $requireAdministratorApproval = false,
    ): bool {
        if (! in_array($payment->status, ['successful', 'confirmed'], true)
            || $payment->amount_kobo !== $application->amount_kobo
            || $payment->currency !== $application->currency
            || $payment->confirmed_at === null
            || $payment->verified_at === null) {
            return false;
        }

        if ($requireAdministratorApproval && (
            $payment->reconciliation_status !== 'reconciled'
            || ! $payment->reconciliations()
                ->where('status', 'reconciled')
                ->whereNotNull('reviewed_by')
                ->whereNotNull('notes')
                ->whereNotNull('reconciled_at')
                ->exists()
        )) {
            return false;
        }

        return $payment->providerEvents()->get()->contains(function ($event) use ($payment): bool {
            $metadata = $event->safe_metadata ?? [];

            return $event->signature_verified
                && $event->provider === $payment->provider
                && ($metadata['provider_verified'] ?? false) === true
                && ($metadata['verification_matches'] ?? false) === true
                && ($metadata['verified_status'] ?? null) === 'successful'
                && ($metadata['verified_amount_kobo'] ?? null) === $payment->amount_kobo
                && ($metadata['verified_currency'] ?? null) === $payment->currency;
        });
    }
}
