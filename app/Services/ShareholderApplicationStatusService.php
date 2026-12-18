<?php

namespace App\Services;

use App\Enums\ShareholderApplicationStatus;
use App\Models\OwnershipRecord;
use App\Models\ShareholderApplication;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ShareholderApplicationStatusService
{
    public function transition(
        ShareholderApplication $application,
        string $toStatus,
        ?User $actor = null,
        ?string $note = null,
    ): ShareholderApplication {
        $transitions = ShareholderApplicationStatus::transitions();

        if (! array_key_exists($toStatus, ShareholderApplicationStatus::LABELS)) {
            throw ValidationException::withMessages(['status' => 'The requested application status is invalid.']);
        }

        return DB::transaction(function () use ($application, $toStatus, $actor, $note, $transitions): ShareholderApplication {
            $lockedApplication = ShareholderApplication::query()
                ->lockForUpdate()
                ->findOrFail($application->getKey());

            if (! in_array($toStatus, $transitions[$lockedApplication->status] ?? [], true)) {
                throw ValidationException::withMessages([
                    'status' => 'This application cannot move from its current status to the requested status.',
                ]);
            }

            $this->assertTransitionRequirements($lockedApplication, $toStatus);
            $fromStatus = $lockedApplication->status;
            $lockedApplication->update(['status' => $toStatus]);
            $lockedApplication->statusHistory()->create([
                'changed_by' => $actor?->getKey(),
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
                'note' => $note,
                'changed_at' => now(),
            ]);

            return $lockedApplication->refresh();
        });
    }

    private function assertTransitionRequirements(ShareholderApplication $application, string $toStatus): void
    {
        if ($toStatus === ShareholderApplicationStatus::PAYMENT_RECEIVED
            && ! $application->paymentTransactions()
                ->whereIn('status', ['successful', 'confirmed'])
                ->where('amount_kobo', $application->amount_kobo)
                ->where('currency', $application->currency)
                ->whereNotNull('confirmed_at')
                ->whereNotNull('verified_at')
                ->exists()) {
            throw ValidationException::withMessages([
                'status' => 'A verified, confirmed payment is required before recording payment received.',
            ]);
        }

        if ($toStatus === ShareholderApplicationStatus::PAYMENT_APPROVED
            && ! $application->paymentTransactions()
                ->whereIn('status', ['successful', 'confirmed'])
                ->where('amount_kobo', $application->amount_kobo)
                ->where('currency', $application->currency)
                ->whereNotNull('confirmed_at')
                ->whereNotNull('verified_at')
                ->where('reconciliation_status', 'reconciled')
                ->whereHas('reconciliations', fn ($query) => $query
                    ->where('status', 'reconciled')
                    ->whereNotNull('reconciled_at'))
                ->exists()) {
            throw ValidationException::withMessages([
                'status' => 'A reconciled payment is required before payment can be approved.',
            ]);
        }

        if ($toStatus === ShareholderApplicationStatus::OWNERSHIP_APPROVED
            && (! $this->hasReconciledVerifiedPayment($application)
                || ! OwnershipRecord::query()
                    ->where('shareholder_application_id', $application->id)
                    ->where('status', 'approved')
                    ->where('shareholder_profile_id', $application->shareholder_profile_id)
                    ->where('department_id', $application->department_id)
                    ->where('shareholder_level_id', $application->shareholder_level_id)
                    ->where('contribution_amount_kobo', $application->amount_kobo)
                    ->where('currency', $application->currency)
                    ->whereHas('ownershipApproval', fn ($query) => $query
                        ->where('decision', 'approved')
                        ->where('allocation_rule_id', $application->allocation_rule_id))
                    ->exists())) {
            throw ValidationException::withMessages([
                'status' => 'A reconciled payment and approved ownership record are required before ownership can be marked approved.',
            ]);
        }

        if ($toStatus === ShareholderApplicationStatus::OWNERSHIP_PENDING
            && ! $this->hasReconciledVerifiedPayment($application)) {
            throw ValidationException::withMessages([
                'status' => 'A reconciled, verified payment is required before ownership review can begin.',
            ]);
        }
    }

    private function hasReconciledVerifiedPayment(ShareholderApplication $application): bool
    {
        return $application->paymentTransactions()
            ->whereIn('status', ['successful', 'confirmed'])
            ->where('amount_kobo', $application->amount_kobo)
            ->where('currency', $application->currency)
            ->whereNotNull('confirmed_at')
            ->whereNotNull('verified_at')
            ->where('reconciliation_status', 'reconciled')
            ->whereHas('reconciliations', fn ($query) => $query
                ->where('status', 'reconciled')
                ->whereNotNull('reconciled_at'))
            ->exists();
    }
}
