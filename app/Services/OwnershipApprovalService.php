<?php

namespace App\Services;

use App\Data\OwnershipReviewResult;
use App\Enums\ShareholderApplicationStatus;
use App\Models\AuditLog;
use App\Models\OwnershipApproval;
use App\Models\OwnershipRecord;
use App\Models\PaymentTransaction;
use App\Models\ShareholderApplication;
use App\Models\User;
use App\Services\Payments\VerifiedPaymentEvidence;
use App\Services\ShareholderNotificationDelivery;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OwnershipApprovalService
{
    public function __construct(
        private readonly OwnershipAllocationResolver $allocationResolver,
        private readonly VerifiedPaymentEvidence $paymentEvidence,
        private readonly ShareholderApplicationStatusService $applicationStatuses,
    ) {}

    public function review(
        ShareholderApplication $application,
        User $reviewer,
        string $decision,
        string $reason,
        ?string $ipAddress = null,
    ): OwnershipReviewResult {
        if (! in_array($decision, ['approved', 'rejected'], true) || trim($reason) === '') {
            throw ValidationException::withMessages([
                'decision' => 'Choose an ownership decision and provide a reason.',
            ]);
        }

        return DB::transaction(function () use ($application, $reviewer, $decision, $reason, $ipAddress): OwnershipReviewResult {
            $lockedApplication = ShareholderApplication::query()
                ->lockForUpdate()
                ->findOrFail($application->id);

            if (! in_array($lockedApplication->status, [
                ShareholderApplicationStatus::PAYMENT_APPROVED,
                ShareholderApplicationStatus::OWNERSHIP_PENDING,
            ], true)) {
                throw ValidationException::withMessages([
                    'application' => 'Only payment-approved applications can enter ownership review.',
                ]);
            }

            if (OwnershipRecord::query()->where('shareholder_application_id', $lockedApplication->id)->exists()) {
                throw ValidationException::withMessages([
                    'application' => 'An ownership record has already been created for this application.',
                ]);
            }

            $departmentExists = $lockedApplication->department()->exists();
            $rule = $lockedApplication->allocationRule;

            if (! $departmentExists || $rule === null
                || $rule->department_id !== $lockedApplication->department_id
                || ! $rule->isCurrentlyApproved()) {
                throw ValidationException::withMessages([
                    'allocation_rule' => 'A currently approved allocation rule for this department is required.',
                ]);
            }

            $payment = $lockedApplication->paymentTransactions()
                ->whereIn('status', ['successful', 'confirmed'])
                ->where('reconciliation_status', 'reconciled')
                ->where('amount_kobo', $lockedApplication->amount_kobo)
                ->where('currency', $lockedApplication->currency)
                ->whereNotNull('confirmed_at')
                ->whereNotNull('verified_at')
                ->lockForUpdate()
                ->get()
                ->first(fn (PaymentTransaction $transaction): bool => $this->paymentEvidence->isVerifiedFor(
                    $transaction,
                    $lockedApplication,
                    requireAdministratorApproval: true,
                ));

            if ($payment === null) {
                throw ValidationException::withMessages([
                    'payment' => 'A matching provider-verified and administrator-approved payment is required.',
                ]);
            }

            $level = $lockedApplication->shareholderLevel;
            $allocation = $this->allocationResolver->resolve($rule, $level);
            $ruleDataHash = hash('sha256', (string) ($rule->getRawOriginal('rule_data') ?? ''));
            $previousApprovals = $lockedApplication->ownershipApprovals()
                ->whereIn('decision', ['approved', 'rejected'])
                ->orderBy('id')
                ->get();
            $requiredApprovals = $previousApprovals->first()?->required_approvals_snapshot
                ?? max(1, (int) config('ownership.approvals_required', 1));

            if ($previousApprovals->contains(function (OwnershipApproval $approval) use ($rule, $ruleDataHash, $allocation, $requiredApprovals): bool {
                return $approval->allocation_rule_id !== $rule->id
                    || $approval->allocation_rule_version_snapshot !== $rule->version
                    || ! hash_equals($approval->allocation_rule_data_sha256_snapshot ?? '', $ruleDataHash)
                    || $approval->required_approvals_snapshot !== $requiredApprovals
                    || $approval->ownership_units !== $allocation->units
                    || $approval->ownership_percentage !== $allocation->percentage;
            })) {
                throw ValidationException::withMessages([
                    'allocation_rule' => 'The approved rule or reviewer policy changed during ownership review. A new application review is required.',
                ]);
            }

            if ($previousApprovals->contains(fn (OwnershipApproval $approval): bool => $approval->decision === 'rejected')) {
                throw ValidationException::withMessages([
                    'application' => 'A rejected ownership review cannot be reopened.',
                ]);
            }

            if ($previousApprovals->contains(fn (OwnershipApproval $approval): bool => $approval->reviewed_by === $reviewer->id)) {
                throw ValidationException::withMessages([
                    'reviewer' => 'A reviewer can record only one ownership decision for this application.',
                ]);
            }

            if ($lockedApplication->status === ShareholderApplicationStatus::PAYMENT_APPROVED) {
                $lockedApplication = $this->applicationStatuses->transition(
                    $lockedApplication,
                    ShareholderApplicationStatus::OWNERSHIP_PENDING,
                    $reviewer,
                    'Ownership review started after payment approval.',
                );
            }

            $reviewedAt = now();
            $approval = OwnershipApproval::create([
                'shareholder_application_id' => $lockedApplication->id,
                'allocation_rule_id' => $rule->id,
                'reviewed_by' => $reviewer->id,
                'decision' => $decision,
                'allocation_rule_version_snapshot' => $rule->version,
                'allocation_rule_data_sha256_snapshot' => $ruleDataHash,
                'required_approvals_snapshot' => $requiredApprovals,
                'ownership_units' => $allocation->units,
                'ownership_percentage' => $allocation->percentage,
                'reason' => trim($reason),
                'decided_at' => $reviewedAt,
            ]);

            $record = null;
            $approvedCount = $lockedApplication->ownershipApprovals()
                ->where('decision', 'approved')
                ->distinct('reviewed_by')
                ->count('reviewed_by');

            if ($decision === 'rejected') {
                $this->applicationStatuses->transition(
                    $lockedApplication,
                    ShareholderApplicationStatus::REJECTED,
                    $reviewer,
                    trim($reason),
                );
            } elseif ($approvedCount >= $requiredApprovals) {
                $record = OwnershipRecord::create([
                    'shareholder_application_id' => $lockedApplication->id,
                    'ownership_approval_id' => $approval->id,
                    'shareholder_profile_id' => $lockedApplication->shareholder_profile_id,
                    'department_id' => $lockedApplication->department_id,
                    'shareholder_level_id' => $lockedApplication->shareholder_level_id,
                    'contribution_amount_kobo' => $payment->amount_kobo,
                    'currency' => $payment->currency,
                    'ownership_units' => $allocation->units,
                    'ownership_percentage' => $allocation->percentage,
                    'status' => 'approved',
                    'approved_at' => $reviewedAt,
                ]);

                $this->applicationStatuses->transition(
                    $lockedApplication,
                    ShareholderApplicationStatus::OWNERSHIP_APPROVED,
                    $reviewer,
                    'Ownership approved under allocation rule version '.$rule->version.'.',
                );
            }

            AuditLog::create([
                'actor_id' => $reviewer->id,
                'event' => 'ownership.review.'.$decision,
                'auditable_type' => OwnershipApproval::class,
                'auditable_id' => $approval->id,
                'metadata' => [
                    'application_reference' => $lockedApplication->reference,
                    'allocation_rule_id' => $rule->id,
                    'allocation_rule_version' => $rule->version,
                    'reviewer_count' => $approvedCount,
                    'required_approvals' => $requiredApprovals,
                    'reason' => trim($reason),
                ],
                'ip_address' => $ipAddress,
                'occurred_at' => $reviewedAt,
            ]);

            if ($decision === 'rejected' || $record !== null) {
                $lockedApplication->loadMissing('shareholderProfile.user');
                app(ShareholderNotificationDelivery::class)->notify(
                    $lockedApplication->shareholderProfile->user,
                    $decision === 'rejected' ? 'Ownership application not approved' : 'Ownership approved',
                    $decision === 'rejected'
                        ? 'Your ownership review was not approved. Sign in to view the application status.'
                        : 'Your ownership has been approved. Your digital certificate is being prepared.',
                    ['type' => 'application', 'reference' => $lockedApplication->reference],
                );
            }

            return new OwnershipReviewResult(
                applicationStatus: $lockedApplication->fresh()->status,
                approvalsRecorded: $approvedCount,
                approvalsRequired: $requiredApprovals,
                ownershipRecord: $record,
            );
        });
    }
}
