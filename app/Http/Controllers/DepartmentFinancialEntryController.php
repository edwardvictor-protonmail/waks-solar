<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\DistributionRecord;
use App\Models\FinancialEntry;
use App\Services\DepartmentFinancialEntryService;
use App\Services\DistributionRecordService;
use App\Services\MoneyAmount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DepartmentFinancialEntryController extends Controller
{
    public function index(Department $department, DistributionRecordService $distributions): View
    {
        $entries = $department->financialEntries()
            ->with([
                'recorder',
                'income',
                'expense',
                'operatingCost',
                'reversalOf',
                'reversals',
                'statusHistory.actor',
            ])
            ->latest('created_at')
            ->paginate(20);
        $distributionRecords = $department->distributions()
            ->with(['financialEntry.recorder', 'policy', 'approver', 'statusHistory.actor'])
            ->latest('created_at')
            ->paginate(10, ['*'], 'distributions_page');
        $currentPolicy = $distributions->currentPolicy($department);

        return view('departments.financial-entries', compact(
            'department',
            'entries',
            'distributionRecords',
            'currentPolicy',
        ));
    }

    public function store(
        Request $request,
        Department $department,
        DepartmentFinancialEntryService $entries,
    ): RedirectResponse {
        $validated = $request->validate([
            'entry_type' => ['required', Rule::in(['income', 'expense', 'operating_cost'])],
            'category' => ['required', 'string', 'min:2', 'max:80'],
            'amount' => ['required', 'string', 'regex:/^(?:0|[1-9]\d{0,15})(?:\.\d{1,2})?$/'],
            'description' => ['required', 'string', 'min:5', 'max:5000'],
            'source_reference' => ['nullable', 'string', 'max:255'],
            'period' => ['nullable', 'string', 'max:20'],
            'effective_at' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
        ]);
        $entries->record($department, $request->user(), $validated);

        return redirect()
            ->route('departments.dashboard.financial-entries', $department->slug)
            ->with('status', 'financial-entry-recorded');
    }

    public function review(
        Request $request,
        Department $department,
        int $entry,
        DepartmentFinancialEntryService $entries,
    ): RedirectResponse {
        $validated = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'reason' => ['required', 'string', 'min:10', 'max:2000'],
        ]);
        $financialEntry = $department->financialEntries()->whereKey($entry)->firstOrFail();
        $entries->review(
            $department,
            $financialEntry,
            $request->user(),
            $validated['decision'],
            $validated['reason'],
            $request->ip(),
        );

        return redirect()
            ->route('departments.dashboard.financial-entries', $department->slug)
            ->with('status', 'financial-entry-reviewed');
    }

    public function reverse(
        Request $request,
        Department $department,
        int $entry,
        DepartmentFinancialEntryService $entries,
    ): RedirectResponse {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:2000'],
        ]);
        $financialEntry = $department->financialEntries()->whereKey($entry)->firstOrFail();
        $entries->reverse($department, $financialEntry, $request->user(), $validated['reason'], $request->ip());

        return redirect()
            ->route('departments.dashboard.financial-entries', $department->slug)
            ->with('status', 'financial-entry-reversal-recorded');
    }

    public function recordDistribution(
        Request $request,
        Department $department,
        DistributionRecordService $distributions,
    ): RedirectResponse {
        $validated = $request->validate([
            'amount' => ['required', 'string', 'regex:/^(?:0|[1-9]\d{0,15})(?:\.\d{1,2})?$/'],
            'description' => ['required', 'string', 'min:5', 'max:5000'],
        ]);
        $distributions->record(
            $department,
            $request->user(),
            MoneyAmount::toKobo($validated['amount']),
            $validated['description'],
        );

        return redirect()
            ->route('departments.dashboard.financial-entries', $department->slug)
            ->with('status', 'distribution-recorded');
    }

    public function reviewDistribution(
        Request $request,
        Department $department,
        int $distribution,
        DistributionRecordService $distributions,
    ): RedirectResponse {
        $validated = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'reason' => ['required', 'string', 'min:10', 'max:2000'],
        ]);
        $record = $department->distributions()->whereKey($distribution)->firstOrFail();
        $distributions->review(
            $department,
            $record,
            $request->user(),
            $validated['decision'],
            $validated['reason'],
            $request->ip(),
        );

        return redirect()
            ->route('departments.dashboard.financial-entries', $department->slug)
            ->with('status', 'distribution-reviewed');
    }
}
