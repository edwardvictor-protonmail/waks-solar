<?php

namespace App\Services\Payments;

use App\Enums\ShareholderApplicationStatus;
use App\Models\AuditLog;
use App\Models\PaymentReconciliation;
use App\Models\PaymentTransaction;
use App\Models\ShareholderApplication;
use App\Models\User;
use App\Services\ShareholderApplicationStatusService;
use App\Services\ShareholderNotificationDelivery;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentReviewService
{
    public function __construct(
        private readonly VerifiedPaymentEvidence $paymentEvidence,
        private readonly ShareholderApplicationStatusService $applicationStatuses,
    ) {}

    public function review(
        PaymentTransaction $payment,
        User $reviewer,
        string $decision,
        string $reason,
        ?string $ipAddress = null,
    ): PaymentTransaction {
        if (! in_array($decision, ['approved', 'rejected'], true) || trim($reason) === '') {
            throw ValidationException::withMessages([
                'decision' => 'Choose an approval decision and provide a reason.',
            ]);
        }

        return DB::transaction(function () use ($payment, $reviewer, $decision, $reason, $ipAddress): PaymentTransaction {
            $lockedPayment = PaymentTransaction::query()
                ->lockForUpdate()
                ->findOrFail($payment->id);
            $application = ShareholderApplication::query()
                ->lockForUpdate()
                ->findOrFail($lockedPayment->shareholder_application_id);

            if ($application->status !== ShareholderApplicationStatus::AWAITING_ADMIN_REVIEW
                || ! $this->paymentEvidence->isVerifiedFor($lockedPayment, $application)
                || ! in_array($lockedPayment->reconciliation_status, ['pending', 'review_required'], true)) {
                throw ValidationException::withMessages([
                    'payment' => 'This payment is not eligible for administrator review.',
                ]);
            }

            $recordedAt = now();
            $reconciliation = PaymentReconciliation::create([
                'payment_transaction_id' => $lockedPayment->id,
                'reviewed_by' => $reviewer->id,
                'status' => $decision === 'approved' ? 'reconciled' : 'rejected',
                'notes' => trim($reason),
                'reconciled_at' => $decision === 'approved' ? $recordedAt : null,
            ]);

            $lockedPayment->update([
                'reconciliation_status' => $decision === 'approved' ? 'reconciled' : 'rejected',
            ]);

            $nextApplicationStatus = $decision === 'approved'
                ? ShareholderApplicationStatus::PAYMENT_APPROVED
                : ShareholderApplicationStatus::REJECTED;

            $this->applicationStatuses->transition(
                $application,
                $nextApplicationStatus,
                $reviewer,
                trim($reason),
            );

            AuditLog::create([
                'actor_id' => $reviewer->id,
                'event' => 'payment.review.'.$decision,
                'auditable_type' => PaymentTransaction::class,
                'auditable_id' => $lockedPayment->id,
                'metadata' => [
                    'reconciliation_id' => $reconciliation->id,
                    'application_reference' => $application->reference,
                    'reason' => trim($reason),
                ],
                'ip_address' => $ipAddress,
                'occurred_at' => $recordedAt,
            ]);

            $application->loadMissing('shareholderProfile.user');
            app(ShareholderNotificationDelivery::class)->notify(
                $application->shareholderProfile->user,
                $decision === 'approved' ? 'Payment approved' : 'Payment rejected',
                $decision === 'approved'
                    ? 'Your payment review is complete. Ownership approval is a separate step.'
                    : 'Your payment review was not approved. Sign in to view the application status.',
                ['type' => 'application', 'reference' => $application->reference],
            );

            return $lockedPayment->refresh();
        });
    }
}
