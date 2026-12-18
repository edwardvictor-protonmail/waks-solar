<?php

namespace App\Services;

use App\Models\Department;
use App\Models\FinancialEntry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DepartmentFinancialSummaryService
{
    public function totals(Department $department, ?Carbon $from = null, ?Carbon $to = null): array
    {
        $amount = 'CAST(entries.amount_kobo AS SIGNED)';
        $signedBalance = "CASE WHEN entries.direction = 'inflow' THEN {$amount} ELSE -{$amount} END";
        $signedExpense = "CASE WHEN entries.direction = 'outflow' THEN {$amount} ELSE -{$amount} END";
        $sourceType = 'COALESCE(reversal_source.entry_type, entries.entry_type)';

        $query = DB::table('financial_entries as entries')
            ->leftJoin('financial_entries as reversal_source', 'entries.reversal_of_id', '=', 'reversal_source.id')
            ->where('entries.department_id', $department->id)
            ->where('entries.status', 'approved')
            ->where('entries.currency', 'NGN')
            ->whereNotNull('entries.effective_at')
            ->when($from, fn ($builder) => $builder->where('entries.effective_at', '>=', $from))
            ->when($to, fn ($builder) => $builder->where('entries.effective_at', '<=', $to));

        $result = $query->selectRaw("
            COALESCE(SUM(CASE WHEN {$sourceType} = 'income' THEN {$signedBalance} ELSE 0 END), 0) AS income_kobo,
            COALESCE(SUM(CASE WHEN {$sourceType} = 'expense' THEN {$signedExpense} ELSE 0 END), 0) AS expenses_kobo,
            COALESCE(SUM(CASE WHEN {$sourceType} = 'operating_cost' THEN {$signedExpense} ELSE 0 END), 0) AS operating_costs_kobo,
            COALESCE(SUM({$signedBalance}), 0) AS reconciled_balance_kobo,
            COUNT(*) AS approved_entry_count
        ")->first();

        return [
            'income_kobo' => (int) $result->income_kobo,
            'expenses_kobo' => (int) $result->expenses_kobo,
            'operating_costs_kobo' => (int) $result->operating_costs_kobo,
            'reconciled_balance_kobo' => (int) $result->reconciled_balance_kobo,
            'approved_entry_count' => (int) $result->approved_entry_count,
        ];
    }

    public function entries(Department $department, ?Carbon $from = null, ?Carbon $to = null): Builder
    {
        return FinancialEntry::query()
            ->where('department_id', $department->id)
            ->where('status', 'approved')
            ->where('currency', 'NGN')
            ->whereNotNull('effective_at')
            ->when($from, fn (Builder $query) => $query->where('effective_at', '>=', $from))
            ->when($to, fn (Builder $query) => $query->where('effective_at', '<=', $to))
            ->with(['income', 'expense', 'operatingCost', 'reversalOf'])
            ->orderBy('effective_at')
            ->orderBy('id');
    }

    public function monthlyTrend(Department $department): array
    {
        $today = now();
        $start = $today->copy()->subMonths(11)->startOfMonth();
        $months = collect(range(0, 11))
            ->map(fn (int $offset): Carbon => $start->copy()->addMonths($offset))
            ->keyBy(fn (Carbon $month): string => $month->format('Y-m'));
        $trend = $months->map(fn (): array => ['income' => 0, 'expenses' => 0, 'operating_costs' => 0]);

        $entries = $department->financialEntries()
            ->where('status', 'approved')
            ->where('currency', 'NGN')
            ->whereBetween('effective_at', [$start, $today])
            ->with('reversalOf')
            ->get();

        foreach ($entries as $entry) {
            $monthKey = $entry->effective_at?->format('Y-m');
            if ($monthKey === null || ! $trend->has($monthKey)) {
                continue;
            }

            $sourceType = $entry->reversalOf?->entry_type ?? $entry->entry_type;
            $balance = $entry->direction === 'inflow'
                ? $entry->amount_kobo
                : -$entry->amount_kobo;

            if ($sourceType === 'income') {
                $trend[$monthKey]['income'] += $balance;
            } elseif ($sourceType === 'expense') {
                $trend[$monthKey]['expenses'] -= $balance;
            } elseif ($sourceType === 'operating_cost') {
                $trend[$monthKey]['operating_costs'] -= $balance;
            }
        }

        return [
            'labels' => $months->values()->map(fn (Carbon $month): string => $month->format('M Y'))->all(),
            'income' => $trend->values()->pluck('income')->all(),
            'expenses' => $trend->values()->pluck('expenses')->all(),
            'operating_costs' => $trend->values()->pluck('operating_costs')->all(),
        ];
    }

    public function verifiedContributions(Department $department): int
    {
        $paymentEvidence = app(\App\Services\Payments\VerifiedPaymentEvidence::class);

        return \App\Models\PaymentTransaction::query()
            ->whereHas('application', fn (Builder $query) => $query->where('department_id', $department->id))
            ->whereIn('status', ['successful', 'confirmed'])
            ->where('reconciliation_status', 'reconciled')
            ->where('currency', 'NGN')
            ->with(['application', 'providerEvents', 'reconciliations'])
            ->get()
            ->filter(fn (\App\Models\PaymentTransaction $payment): bool => $paymentEvidence->isVerifiedFor(
                $payment,
                $payment->application,
                true,
            ))
            ->sum('amount_kobo');
    }

    public function registrations(Department $department): int
    {
        return $department->applications()
            ->whereNotIn('status', ['draft', 'cancelled', 'rejected'])
            ->distinct()
            ->count('shareholder_profile_id');
    }

    public function approvedOwnershipUnits(Department $department): ?string
    {
        $approved = $department->ownershipRecords()->where('status', 'approved');
        $count = (clone $approved)->count();
        $withUnits = (clone $approved)->whereNotNull('ownership_units')->count();

        if ($count === 0 || $count !== $withUnits) {
            return null;
        }

        $sum = DB::table('ownership_records')
            ->where('department_id', $department->id)
            ->where('status', 'approved')
            ->sum('ownership_units');

        return is_string($sum) ? $sum : (string) $sum;
    }
}
