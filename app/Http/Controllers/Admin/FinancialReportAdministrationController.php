<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\FinancialReportPublication;
use App\Services\ShareholderAudienceNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class FinancialReportAdministrationController extends Controller
{
    public function index(): View
    {
        $reports = FinancialReportPublication::query()
            ->with(['department:id,name,slug', 'publisher:id,name'])
            ->with('statusHistory.actor:id,name')
            ->latest('period_end')
            ->paginate(20);

        return view('admin.financial-reports.index', compact('reports'));
    }

    public function publish(
        Request $request,
        FinancialReportPublication $report,
        ShareholderAudienceNotifier $audiences,
    ): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $report, $validated): void {
            $locked = FinancialReportPublication::query()->lockForUpdate()->findOrFail($report->id);
            if (! in_array($locked->status, ['draft', 'pending_review'], true)) {
                throw ValidationException::withMessages(['report' => 'This report is not awaiting publication.']);
            }
            if (! Storage::disk($locked->storage_disk)->exists($locked->storage_path)) {
                throw ValidationException::withMessages(['report' => 'The report file is missing from its private storage location.']);
            }

            $fromStatus = $locked->status;
            $locked->update([
                'status' => 'published',
                'published_by' => $request->user()->id,
                'approved_at' => now(),
                'published_at' => now(),
            ]);
            $locked->statusHistory()->create([
                'changed_by' => $request->user()->id,
                'from_status' => $fromStatus,
                'to_status' => 'published',
                'reason' => trim($validated['reason']),
                'changed_at' => now(),
            ]);
            AuditLog::create([
                'actor_id' => $request->user()->id,
                'event' => 'financial_report.published',
                'auditable_type' => FinancialReportPublication::class,
                'auditable_id' => $locked->id,
                'metadata' => [
                    'department_id' => $locked->department_id,
                    'reason' => trim($validated['reason']),
                ],
                'ip_address' => $request->ip(),
                'occurred_at' => now(),
            ]);
        });

        $report->refresh();
        $audiences->notifyDepartment(
            $report->department_id,
            'Financial report published',
            'An official financial report has been published for your department.',
            ['type' => 'financial_report', 'id' => $report->id],
        );

        return redirect()->route('admin.financial-reports.index')->with('status', 'financial-report-published');
    }

    public function unpublish(Request $request, FinancialReportPublication $report): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $report, $validated): void {
            $locked = FinancialReportPublication::query()->lockForUpdate()->findOrFail($report->id);
            if ($locked->status !== 'published') {
                throw ValidationException::withMessages(['report' => 'Only a currently published report can be withdrawn.']);
            }

            $locked->update(['status' => 'withdrawn']);
            $locked->statusHistory()->create([
                'changed_by' => $request->user()->id,
                'from_status' => 'published',
                'to_status' => 'withdrawn',
                'reason' => trim($validated['reason']),
                'changed_at' => now(),
            ]);
            AuditLog::create([
                'actor_id' => $request->user()->id,
                'event' => 'financial_report.withdrawn',
                'auditable_type' => FinancialReportPublication::class,
                'auditable_id' => $locked->id,
                'metadata' => [
                    'department_id' => $locked->department_id,
                    'reason' => trim($validated['reason']),
                ],
                'ip_address' => $request->ip(),
                'occurred_at' => now(),
            ]);
        });

        return redirect()->route('admin.financial-reports.index')->with('status', 'financial-report-withdrawn');
    }
}
