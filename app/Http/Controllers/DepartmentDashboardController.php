<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\FinancialReportPublication;
use App\Models\ShareholderApplication;
use App\Services\DepartmentFinanceAccess;
use App\Services\DepartmentFinancialSummaryService;
use App\Services\DistributionRecordService;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DepartmentDashboardController extends Controller
{
    public function index(Request $request, DepartmentFinanceAccess $access): View
    {
        $departments = $access->departmentsFor($request->user())
            ->orderBy('name')
            ->paginate(20);

        return view('departments.dashboard-index', compact('departments'));
    }

    public function show(
        Department $department,
        DepartmentFinancialSummaryService $summaryService,
        DistributionRecordService $distributionService,
    ): View {
        $verifiedContributionsKobo = $summaryService->verifiedContributions($department);
        $fundingTargetKobo = $department->funding_target_kobo;
        $fundingProgress = $fundingTargetKobo > 0
            ? min(100, round(($verifiedContributionsKobo / $fundingTargetKobo) * 100, 1))
            : null;

        $financialEntries = $department->financialEntries()
            ->with(['recorder', 'income', 'expense', 'operatingCost', 'reversalOf'])
            ->latest('effective_at')
            ->limit(8)
            ->get();
        $financialReports = $department->reports()->latest('period_start')->paginate(5, ['*'], 'reports_page');
        $distributions = $department->distributions()
            ->where('status', 'approved')
            ->whereNotNull('approved_at')
            ->with(['financialEntry', 'policy'])
            ->latest('created_at')
            ->limit(5)
            ->get();
        $developmentUpdates = $department->developmentUpdates()
            ->where('status', 'published')
            ->where('is_public', true)
            ->whereNotNull('approved_at')
            ->where('approved_at', '<=', now())
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->latest('published_at')
            ->limit(5)
            ->get();
        $currentPolicy = $distributionService->currentPolicy($department);

        return view('departments.dashboard', [
            'department' => $department,
            'registrations' => $summaryService->registrations($department),
            'verifiedContributionsKobo' => $verifiedContributionsKobo,
            'fundingTargetKobo' => $fundingTargetKobo,
            'fundingProgress' => $fundingProgress,
            'ownershipUnits' => $summaryService->approvedOwnershipUnits($department),
            'financialSummary' => $summaryService->totals($department),
            'financialTrend' => $summaryService->monthlyTrend($department),
            'financialEntries' => $financialEntries,
            'financialReports' => $financialReports,
            'distributions' => $distributions,
            'developmentUpdates' => $developmentUpdates,
            'currentPolicy' => $currentPolicy,
        ]);
    }

    public function shareholders(Request $request, Department $department): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'ownership' => ['nullable', Rule::in(['approved', 'pending', 'not_approved'])],
        ]);

        $applications = ShareholderApplication::query()
            ->where('department_id', $department->id)
            ->with([
                'shareholderProfile',
                'shareholderProfile.user:id,name',
                'shareholderLevel',
                'ownershipRecord',
                'ownershipRecord.certificates',
            ])
            ->when($filters['q'] ?? null, function (Builder $query, string $search): void {
                $term = '%'.$search.'%';
                $query->where(function (Builder $query) use ($term): void {
                    $query
                        ->where('reference', 'like', $term)
                        ->orWhere('applicant_name_snapshot', 'like', $term)
                        ->orWhere('shareholder_number_snapshot', 'like', $term)
                        ->orWhereHas('shareholderLevel', fn (Builder $level) => $level->where('name', 'like', $term));
                });
            })
            ->when($filters['ownership'] ?? null, function (Builder $query, string $ownership): void {
                if ($ownership === 'approved') {
                    $query->whereHas('ownershipRecord', fn (Builder $record) => $record->where('status', 'approved'));
                    return;
                }

                if ($ownership === 'pending') {
                    $query->whereHas('ownershipRecord', fn (Builder $record) => $record->where('status', 'pending'));
                    return;
                }

                $query->whereDoesntHave('ownershipRecord');
            })
            ->latest('submitted_at')
            ->paginate(15)
            ->withQueryString();

        return view('departments.shareholders', compact('department', 'applications', 'filters'));
    }

    public function downloadPublication(
        Department $department,
        FinancialReportPublication $report,
    ): StreamedResponse {
        abort_unless((int) $report->department_id === (int) $department->id, 404);
        abort_unless(Storage::disk($report->storage_disk)->exists($report->storage_path), 404);

        return Storage::disk($report->storage_disk)->download(
            $report->storage_path,
            basename($report->storage_path),
        );
    }
}
