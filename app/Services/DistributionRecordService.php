<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Department;
use App\Models\DistributionPolicy;
use App\Models\DistributionRecord;
use App\Models\FinancialEntry;
use App\Models\User;
use App\Services\ShareholderAudienceNotifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DistributionRecordService
{
    public function record(
        Department $department,
        User $recorder,
        int $amountKobo,
        string $description,
    ): DistributionRecord {
        if ($amountKobo < 1) {
            throw ValidationException::withMessages([
                'amount' => 'Distribution amounts must be greater than zero.',
            ]);
        }

        return DB::transaction(function () use ($department, $recorder, $amountKobo, $description): DistributionRecord {
            $policy = $this->currentPolicy($department, true);

            if ($policy === null) {
                throw ValidationException::withMessages([
                    'distribution_policy' => 'A currently effective, company-approved distribution policy is required.',
                ]);
            }

            $entry = $department->financialEntries()->create([
                'recorded_by' => $recorder->id,
                'entry_type' => 'distribution',
                'direction' => 'outflow',
                'amount_kobo' => $amountKobo,
                'currency' => 'NGN',
                'reference' => 'WSF-'.Str::upper((string) Str::ulid()),
                'description' => trim($description),
                'status' => 'pending',
                'effective_at' => now(),
            ]);
            $entry->statusHistory()->create([
                'changed_by' => $recorder->id,
                'from_status' => null,
                'to_status' => 'pending',
                'reason' => 'Submitted under distribution policy version '.$policy->version.'.',
                'changed_at' => now(),
            ]);

            $distribution = $department->distributions()->create([
                'distribution_policy_id' => $policy->id,
                'financial_entry_id' => $entry->id,
                'reference' => 'WSD-'.Str::upper((string) Str::ulid()),
                'status' => 'pending',
            ]);
            $distribution->statusHistory()->create([
                'changed_by' => $recorder->id,
                'from_status' => null,
                'to_status' => 'pending',
                'reason' => 'Submitted for independent review.',
                'changed_at' => now(),
            ]);

            AuditLog::create([
                'actor_id' => $recorder->id,
                'event' => 'department.distribution.recorded',
                'auditable_type' => DistributionRecord::class,
                'auditable_id' => $distribution->id,
                'metadata' => [
                    'department_id' => $department->id,
                    'financial_entry_id' => $entry->id,
                    'distribution_policy_id' => $policy->id,
                    'amount_kobo' => $amountKobo,
                ],
                'occurred_at' => now(),
            ]);

            return $distribution->load(['policy', 'financialEntry']);
        });
    }

    public function review(
        Department $department,
        DistributionRecord $distribution,
        User $reviewer,
        string $decision,
        string $reason,
        ?string $ipAddress = null,
    ): DistributionRecord {
        if (! in_array($decision, ['approved', 'rejected'], true) || trim($reason) === '') {
            throw ValidationException::withMessages([
                'decision' => 'Choose an approval decision and provide a reason.',
            ]);
        }

        return DB::transaction(function () use ($department, $distribution, $reviewer, $decision, $reason, $ipAddress): DistributionRecord {
            $locked = DistributionRecord::query()->lockForUpdate()->with('financialEntry', 'policy')->findOrFail($distribution->id);
            $entry = FinancialEntry::query()->lockForUpdate()->findOrFail($locked->financial_entry_id);

            if ($locked->department_id !== $department->id
                || $locked->status !== 'pending'
                || $entry->status !== 'pending') {
                throw ValidationException::withMessages([
                    'distribution' => 'This distribution is not eligible for review.',
                ]);
            }

            if ((int) $entry->recorded_by === (int) $reviewer->id) {
                throw ValidationException::withMessages([
                    'review' => 'You cannot review a distribution that you recorded.',
                ]);
            }

            if ($decision === 'approved'
                && ($locked->policy === null
                    || $this->currentPolicy($department, true)?->id !== $locked->distribution_policy_id)) {
                throw ValidationException::withMessages([
                    'distribution_policy' => 'The distribution policy is no longer the currently approved policy.',
                ]);
            }

            $entry->update(['status' => $decision]);
            $entry->statusHistory()->create([
                'changed_by' => $reviewer->id,
                'from_status' => 'pending',
                'to_status' => $decision,
                'reason' => trim($reason),
                'changed_at' => now(),
            ]);

            $locked->update([
                'status' => $decision,
                'approved_by' => $decision === 'approved' ? $reviewer->id : null,
                'approval_basis' => $decision === 'approved' ? trim($reason) : null,
                'approved_at' => $decision === 'approved' ? now() : null,
            ]);
            $locked->statusHistory()->create([
                'changed_by' => $reviewer->id,
                'from_status' => 'pending',
                'to_status' => $decision,
                'reason' => trim($reason),
                'changed_at' => now(),
            ]);

            AuditLog::create([
                'actor_id' => $reviewer->id,
                'event' => 'department.distribution.'.$decision,
                'auditable_type' => DistributionRecord::class,
                'auditable_id' => $locked->id,
                'metadata' => ['financial_entry_id' => $entry->id, 'reason' => trim($reason)],
                'ip_address' => $ipAddress,
                'occurred_at' => now(),
            ]);

            if ($decision === 'approved') {
                app(ShareholderAudienceNotifier::class)->notifyDepartmentOwners(
                    $department->id,
                    'Approved distribution recorded',
                    'An officially approved distribution record is available for this department.',
                    ['type' => 'distribution', 'id' => $locked->id],
                );
            }

            return $locked->refresh();
        });
    }

    public function currentPolicy(Department $department, bool $lock = false): ?DistributionPolicy
    {
        $query = $department->distributionPolicies()
            ->currentlyApproved()
            ->orderByDesc('effective_at')
            ->orderByDesc('version');

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->first();
    }
}
