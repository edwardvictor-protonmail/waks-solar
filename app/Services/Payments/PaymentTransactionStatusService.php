<?php

namespace App\Services\Payments;

use App\Data\Payments\PaymentVerification;
use App\Enums\PaymentTransactionStatus;
use App\Exceptions\Payments\PaymentProcessingConflictException;
use App\Models\PaymentProviderEvent;
use App\Models\PaymentTransaction;
use App\Models\PaymentTransactionStatusHistory;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PaymentTransactionStatusService
{
    public function recordCreated(PaymentTransaction $transaction, ?User $actor = null): void
    {
        $transaction->statusHistory()->create([
            'changed_by' => $actor?->getKey(),
            'from_status' => null,
            'to_status' => PaymentTransactionStatus::PENDING->value,
            'source' => 'system',
            'note' => $transaction->provider === 'sandbox'
                ? 'Sandbox transaction created; no real money was collected.'
                : 'Payment transaction created.',
            'changed_at' => now(),
        ]);
    }

    public function transition(
        PaymentTransaction $transaction,
        PaymentTransactionStatus $toStatus,
        ?PaymentProviderEvent $providerEvent = null,
        ?User $actor = null,
        ?string $note = null,
        string $source = 'provider',
    ): PaymentTransaction {
        return DB::transaction(function () use ($transaction, $toStatus, $providerEvent, $actor, $note, $source): PaymentTransaction {
            $locked = PaymentTransaction::query()->lockForUpdate()->findOrFail($transaction->getKey());
            $fromStatus = PaymentTransactionStatus::tryFrom($locked->status);

            if ($locked->status === 'confirmed') {
                $fromStatus = PaymentTransactionStatus::SUCCESSFUL;
            }

            if ($fromStatus === null) {
                throw new PaymentProcessingConflictException('The payment transaction has an unsupported current status.');
            }

            if ($fromStatus !== $toStatus && ! in_array($toStatus, $fromStatus->allowedTransitions(), true)) {
                throw new PaymentProcessingConflictException('The payment transaction cannot move to the requested status.');
            }

            $fromStatusValue = $locked->status;
            $updates = ['status' => $toStatus->value];

            if ($toStatus === PaymentTransactionStatus::SUCCESSFUL) {
                $updates['confirmed_at'] = $locked->confirmed_at ?? now();
                $updates['verified_at'] = $locked->verified_at ?? now();

                if (! in_array($locked->status, [
                    PaymentTransactionStatus::SUCCESSFUL->value,
                    'confirmed',
                ], true)) {
                    $updates['reconciliation_status'] = 'pending';
                }
            } elseif ($toStatus === PaymentTransactionStatus::UNDER_REVIEW) {
                $updates['reconciliation_status'] = 'review_required';
            } elseif ($toStatus === PaymentTransactionStatus::FAILED) {
                $updates['reconciliation_status'] = 'pending';
            } elseif (in_array($toStatus, [PaymentTransactionStatus::REFUNDED, PaymentTransactionStatus::REVERSED], true)) {
                $updates['reconciliation_status'] = 'pending';
            }

            $locked->update($updates);
            PaymentTransactionStatusHistory::create([
                'payment_transaction_id' => $locked->id,
                'payment_provider_event_id' => $providerEvent?->id,
                'changed_by' => $actor?->getKey(),
                'from_status' => $fromStatusValue,
                'to_status' => $toStatus->value,
                'source' => $source,
                'note' => $note,
                'changed_at' => now(),
            ]);

            return $locked->refresh();
        });
    }

    public function verifiedDetailsMatch(PaymentTransaction $transaction, PaymentVerification $verification): bool
    {
        return $verification->verified
            && hash_equals($transaction->provider_reference ?? '', $verification->providerReference)
            && $transaction->amount_kobo === $verification->amountKobo
            && $transaction->currency === $verification->currency;
    }
}
