<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Department;
use App\Models\DistributionPolicy;
use App\Models\DistributionPolicyApproval;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DistributionPolicyService
{
    public function propose(
        Department $department,
        User $creator,
        string $title,
        string $policyText,
        string $effectiveAt,
    ): DistributionPolicy {
        return DB::transaction(function () use ($department, $creator, $title, $policyText, $effectiveAt): DistributionPolicy {
            Department::query()->lockForUpdate()->findOrFail($department->id);

            if ($department->distributionPolicies()->where('status', 'draft')->exists()) {
                throw ValidationException::withMessages([
                    'policy' => 'Review or reject the existing draft before proposing another policy.',
                ]);
            }

            $version = ((int) $department->distributionPolicies()->max('version')) + 1;
            $policy = $department->distributionPolicies()->create([
                'version' => $version,
                'title' => trim($title),
                'policy_text' => trim($policyText),
                'status' => 'draft',
                'created_by' => $creator->id,
                'effective_at' => $effectiveAt,
            ]);

            AuditLog::create([
                'actor_id' => $creator->id,
                'event' => 'department.distribution_policy.proposed',
                'auditable_type' => DistributionPolicy::class,
                'auditable_id' => $policy->id,
                'metadata' => ['department_id' => $department->id, 'version' => $version],
                'occurred_at' => now(),
            ]);

            return $policy;
        });
    }

    public function review(
        DistributionPolicy $policy,
        User $reviewer,
        string $decision,
        string $reason,
        ?string $ipAddress = null,
    ): DistributionPolicy {
        if (! in_array($decision, ['approved', 'rejected'], true) || trim($reason) === '') {
            throw ValidationException::withMessages([
                'decision' => 'Choose a decision and provide a reason.',
            ]);
        }

        return DB::transaction(function () use ($policy, $reviewer, $decision, $reason, $ipAddress): DistributionPolicy {
            $lockedPolicy = DistributionPolicy::query()->lockForUpdate()->findOrFail($policy->id);

            if ($lockedPolicy->status !== 'draft') {
                throw ValidationException::withMessages([
                    'policy' => 'Only a draft distribution policy can be reviewed.',
                ]);
            }

            if ((int) $lockedPolicy->created_by === (int) $reviewer->id) {
                throw ValidationException::withMessages([
                    'review' => 'The policy proposer cannot approve or reject their own policy.',
                ]);
            }

            DistributionPolicyApproval::create([
                'distribution_policy_id' => $lockedPolicy->id,
                'reviewed_by' => $reviewer->id,
                'decision' => $decision,
                'reason' => trim($reason),
                'decided_at' => now(),
            ]);
            $lockedPolicy->update(['status' => $decision]);

            AuditLog::create([
                'actor_id' => $reviewer->id,
                'event' => 'department.distribution_policy.'.$decision,
                'auditable_type' => DistributionPolicy::class,
                'auditable_id' => $lockedPolicy->id,
                'metadata' => ['reason' => trim($reason)],
                'ip_address' => $ipAddress,
                'occurred_at' => now(),
            ]);

            return $lockedPolicy->refresh();
        });
    }
}
