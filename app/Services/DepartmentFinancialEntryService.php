<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Department;
use App\Models\DistributionRecord;
use App\Models\FinancialEntry;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DepartmentFinancialEntryService
{
    public function record(Department $department, User $recorder, array $data): FinancialEntry
    {
        return DB::transaction(function () use ($department, $recorder, $data): FinancialEntry {
            $entryType = $data['entry_type'];
            $entry = $department->financialEntries()->create([
                'recorded_by' => $recorder->id,
                'entry_type' => $entryType,
                'direction' => $entryType === 'income' ? 'inflow' : 'outflow',
                'amount_kobo' => MoneyAmount::toKobo($data['amount']),
                'currency' => 'NGN',
                'reference' => 'WSF-'.Str::upper((string) Str::ulid()),
                'description' => trim($data['description']),
                'status' => 'pending',
                'effective_at' => $data['effective_at'],
            ]);

            match ($entryType) {
                'income' => $entry->income()->create([
                    'income_category' => trim($data['category']),
                    'source_reference' => $data['source_reference'] ?? null,
                ]),
                'expense' => $entry->expense()->create([
                    'expense_category' => trim($data['category']),
                    'payee_reference' => $data['source_reference'] ?? null,
                ]),
                'operating_cost' => $entry->operatingCost()->create([
                    'cost_category' => trim($data['category']),
                    'period' => $data['period'] ?? null,
                ]),
            };

            $this->recordStatus($entry, $recorder, null, 'pending', 'Submitted for independent review.');
            $this->audit($recorder, $entry, 'department.finance.entry.recorded', [
                'department_id' => $department->id,
                'entry_type' => $entryType,
                'amount_kobo' => $entry->amount_kobo,
            ]);

            return $entry->load(['income', 'expense', 'operatingCost']);
        });
    }

    public function review(
        Department $department,
        FinancialEntry $entry,
        User $reviewer,
        string $decision,
        string $reason,
        ?string $ipAddress = null,
    ): FinancialEntry {
        if (! in_array($decision, ['approved', 'rejected'], true) || trim($reason) === '') {
            throw ValidationException::withMessages([
                'decision' => 'Choose an approval decision and provide a reason.',
            ]);
        }

        return DB::transaction(function () use ($department, $entry, $reviewer, $decision, $reason, $ipAddress): FinancialEntry {
            $lockedEntry = FinancialEntry::query()->lockForUpdate()->findOrFail($entry->id);

            if ($lockedEntry->department_id !== $department->id
                || $lockedEntry->entry_type === 'distribution'
                || $lockedEntry->status !== 'pending') {
                throw ValidationException::withMessages([
                    'entry' => 'This financial entry is not eligible for review.',
                ]);
            }

            if ((int) $lockedEntry->recorded_by === (int) $reviewer->id) {
                throw ValidationException::withMessages([
                    'review' => 'You cannot review a financial entry that you recorded.',
                ]);
            }

            $fromStatus = $lockedEntry->status;
            $lockedEntry->update(['status' => $decision]);
            $this->recordStatus($lockedEntry, $reviewer, $fromStatus, $decision, trim($reason));
            if ($decision === 'approved' && $lockedEntry->entry_type === 'reversal') {
                $distribution = DistributionRecord::query()
                    ->where('financial_entry_id', $lockedEntry->reversal_of_id)
                    ->lockForUpdate()
                    ->first();

                if ($distribution !== null && $distribution->status === 'approved') {
                    $distribution->update(['status' => 'reversed']);
                    $distribution->statusHistory()->create([
                        'changed_by' => $reviewer->id,
                        'from_status' => 'approved',
                        'to_status' => 'reversed',
                        'reason' => trim($reason),
                        'changed_at' => now(),
                    ]);
                }
            }
            $this->audit($reviewer, $lockedEntry, 'department.finance.entry.'.$decision, [
                'department_id' => $department->id,
                'reason' => trim($reason),
            ], $ipAddress);

            return $lockedEntry->refresh();
        });
    }

    public function reverse(
        Department $department,
        FinancialEntry $entry,
        User $recorder,
        string $reason,
        ?string $ipAddress = null,
    ): FinancialEntry {
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['reason' => 'A reversal reason is required.']);
        }

        return DB::transaction(function () use ($department, $entry, $recorder, $reason, $ipAddress): FinancialEntry {
            $original = FinancialEntry::query()->lockForUpdate()->findOrFail($entry->id);

            if ($original->department_id !== $department->id
                || $original->status !== 'approved'
                || $original->entry_type === 'reversal'
                || ($original->entry_type === 'distribution'
                    && ! $original->distribution()->where('status', 'approved')->exists())
                || $original->reversals()->whereIn('status', ['pending', 'approved'])->exists()) {
                throw ValidationException::withMessages([
                    'entry' => 'Only approved entries without an active reversal can be reversed.',
                ]);
            }

            $reversal = $department->financialEntries()->create([
                'reversal_of_id' => $original->id,
                'recorded_by' => $recorder->id,
                'entry_type' => 'reversal',
                'direction' => $original->direction === 'inflow' ? 'outflow' : 'inflow',
                'amount_kobo' => $original->amount_kobo,
                'currency' => $original->currency,
                'reference' => 'WSF-'.Str::upper((string) Str::ulid()),
                'description' => 'Reversal of '.$original->reference.': '.trim($reason),
                'status' => 'pending',
                'effective_at' => now(),
            ]);

            $this->recordStatus($reversal, $recorder, null, 'pending', trim($reason));
            $this->audit($recorder, $reversal, 'department.finance.entry.reversal_recorded', [
                'department_id' => $department->id,
                'reversal_of_id' => $original->id,
                'reason' => trim($reason),
            ], $ipAddress);

            return $reversal;
        });
    }

    private function recordStatus(
        FinancialEntry $entry,
        User $actor,
        ?string $fromStatus,
        string $toStatus,
        ?string $reason,
    ): void {
        $entry->statusHistory()->create([
            'changed_by' => $actor->id,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'reason' => $reason,
            'changed_at' => now(),
        ]);
    }

    private function audit(
        User $actor,
        FinancialEntry $entry,
        string $event,
        array $metadata,
        ?string $ipAddress = null,
    ): void {
        AuditLog::create([
            'actor_id' => $actor->id,
            'event' => $event,
            'auditable_type' => FinancialEntry::class,
            'auditable_id' => $entry->id,
            'metadata' => $metadata,
            'ip_address' => $ipAddress,
            'occurred_at' => now(),
        ]);
    }
}
