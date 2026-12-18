<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\AuditLog;
use App\Models\FinancialReportPublication;
use App\Services\DepartmentFinancialSummaryService;
use App\Services\MoneyAmount;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DepartmentFinancialReportController extends Controller
{
    public function index(
        Request $request,
        Department $department,
        DepartmentFinancialSummaryService $summaryService,
    ): View {
        [$from, $to, $period, $filters] = $this->range($request);
        $entries = $summaryService->entries($department, $from, $to)
            ->paginate(50)
            ->withQueryString();

        return view('departments.financial-report', [
            'department' => $department,
            'period' => $period,
            'filters' => $filters,
            'from' => $from,
            'to' => $to,
            'totals' => $summaryService->totals($department, $from, $to),
            'entries' => $entries,
        ]);
    }

    public function csv(
        Request $request,
        Department $department,
        DepartmentFinancialSummaryService $summaryService,
    ): StreamedResponse {
        [$from, $to, $period] = $this->range($request);
        $query = $summaryService->entries($department, $from, $to);
        $filename = $department->slug.'-financial-report-'.$from->format('Ymd').'-'.$to->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($query): void {
            $output = fopen('php://output', 'wb');
            fputcsv($output, [
                'Effective date',
                'Reference',
                'Entry type',
                'Category',
                'Direction',
                'Amount (NGN)',
                'Amount (kobo)',
                'Currency',
                'Source reference',
                'Description',
            ]);

            $query->chunkById(500, function ($entries) use ($output): void {
                foreach ($entries as $entry) {
                    $sourceType = $entry->reversalOf?->entry_type ?? $entry->entry_type;
                    $category = $entry->income?->income_category
                        ?? $entry->expense?->expense_category
                        ?? $entry->operatingCost?->cost_category
                        ?? ($entry->entry_type === 'reversal' ? 'Reversal of '.$sourceType : ucfirst(str_replace('_', ' ', $entry->entry_type)));
                    $sourceReference = $entry->income?->source_reference
                        ?? $entry->expense?->payee_reference
                        ?? $entry->reversalOf?->reference;

                    fputcsv($output, [
                        $entry->effective_at?->toIso8601String(),
                        $this->safeSpreadsheetText($entry->reference),
                        $this->safeSpreadsheetText($entry->entry_type),
                        $this->safeSpreadsheetText($category),
                        $entry->direction,
                        MoneyAmount::fromKobo($entry->amount_kobo),
                        $entry->amount_kobo,
                        $entry->currency,
                        $this->safeSpreadsheetText($sourceReference ?? ''),
                        $this->safeSpreadsheetText($entry->description),
                    ]);
                }
            });

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function pdf(
        Request $request,
        Department $department,
        DepartmentFinancialSummaryService $summaryService,
    ): \Symfony\Component\HttpFoundation\Response {
        [$from, $to, $period] = $this->range($request);

        return Pdf::loadView('departments.financial-report-pdf', [
            'department' => $department,
            'period' => $period,
            'from' => $from,
            'to' => $to,
            'totals' => $summaryService->totals($department, $from, $to),
            'entries' => $summaryService->entries($department, $from, $to)->get(),
        ])
            ->setPaper('a4', 'landscape')
            ->download($department->slug.'-financial-report-'.$from->format('Ymd').'-'.$to->format('Ymd').'.pdf');
    }

    public function store(
        Request $request,
        Department $department,
        DepartmentFinancialSummaryService $summaryService,
    ): \Illuminate\Http\RedirectResponse {
        $validated = $request->validate([
            'title' => ['required', 'string', 'min:5', 'max:180'],
            'period' => ['required', Rule::in(['daily', 'monthly', 'annual', 'custom'])],
            'date' => ['nullable', 'required_unless:period,custom', 'date_format:Y-m-d'],
            'from' => ['nullable', 'required_if:period,custom', 'date_format:Y-m-d'],
            'to' => ['nullable', 'required_if:period,custom', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        [$from, $to, $period] = $this->rangeFromValidated($validated);
        $pdf = Pdf::loadView('departments.financial-report-pdf', [
            'department' => $department,
            'period' => $period,
            'from' => $from,
            'to' => $to,
            'totals' => $summaryService->totals($department, $from, $to),
            'entries' => $summaryService->entries($department, $from, $to)->get(),
        ])
            ->setPaper('a4', 'landscape')
            ->setOption('isRemoteEnabled', false)
            ->setOption('isPhpEnabled', false)
            ->output();

        $reference = 'WSR-'.Str::upper((string) Str::ulid());
        $path = 'financial-reports/'.$department->slug.'/'.$reference.'.pdf';

        DB::transaction(function () use (
            $request,
            $department,
            $validated,
            $from,
            $to,
            $pdf,
            $path,
        ): void {
            if (! Storage::disk('private')->put($path, $pdf)) {
                throw new \RuntimeException('The financial report could not be stored privately.');
            }

            $report = $department->reports()->create([
                'published_by' => $request->user()->id,
                'title' => trim($validated['title']),
                'period_start' => $from->toDateString(),
                'period_end' => $to->toDateString(),
                'storage_disk' => 'private',
                'storage_path' => $path,
                'status' => 'pending_review',
            ]);

            $report->statusHistory()->create([
                'changed_by' => $request->user()->id,
                'from_status' => 'draft',
                'to_status' => 'pending_review',
                'reason' => 'Department report submitted for company publication review.',
                'changed_at' => now(),
            ]);
            AuditLog::create([
                'actor_id' => $request->user()->id,
                'event' => 'department.finance.report.submitted',
                'auditable_type' => FinancialReportPublication::class,
                'auditable_id' => $report->id,
                'metadata' => [
                    'department_id' => $department->id,
                    'period_start' => $from->toDateString(),
                    'period_end' => $to->toDateString(),
                ],
                'ip_address' => $request->ip(),
                'occurred_at' => now(),
            ]);
        });

        return redirect()
            ->route('departments.dashboard.reports', [
                'department' => $department->slug,
                'period' => $validated['period'],
                'date' => $validated['date'] ?? null,
                'from' => $validated['from'] ?? null,
                'to' => $validated['to'] ?? null,
            ])
            ->with('status', 'financial-report-submitted');
    }

    public function publication(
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

    /**
     * @return array{Carbon, Carbon, string, array<string, string|null>}
     */
    private function range(Request $request): array
    {
        $requestedPeriod = (string) $request->input('period', 'monthly');
        $validated = $request->validate([
            'period' => ['nullable', Rule::in(['daily', 'monthly', 'annual', 'custom'])],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'from' => [Rule::requiredIf($requestedPeriod === 'custom'), 'nullable', 'date_format:Y-m-d'],
            'to' => [Rule::requiredIf($requestedPeriod === 'custom'), 'nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        $period = $validated['period'] ?? 'monthly';

        if ($period === 'custom') {
            $from = Carbon::createFromFormat('Y-m-d', $validated['from'])->startOfDay();
            $to = Carbon::createFromFormat('Y-m-d', $validated['to'])->endOfDay();
        } else {
            $date = Carbon::createFromFormat('Y-m-d', $validated['date'] ?? today()->format('Y-m-d'));
            [$from, $to] = match ($period) {
                'daily' => [$date->copy()->startOfDay(), $date->copy()->endOfDay()],
                'annual' => [$date->copy()->startOfYear(), $date->copy()->endOfYear()],
                default => [$date->copy()->startOfMonth(), $date->copy()->endOfMonth()],
            };
        }

        return [$from, $to, $period, [
            'date' => $validated['date'] ?? null,
            'from' => $validated['from'] ?? null,
            'to' => $validated['to'] ?? null,
        ]];
    }

    private function rangeFromValidated(array $validated): array
    {
        $period = $validated['period'];

        if ($period === 'custom') {
            $from = Carbon::createFromFormat('Y-m-d', $validated['from'])->startOfDay();
            $to = Carbon::createFromFormat('Y-m-d', $validated['to'])->endOfDay();
        } else {
            $date = Carbon::createFromFormat('Y-m-d', $validated['date'] ?? today()->format('Y-m-d'));
            [$from, $to] = match ($period) {
                'daily' => [$date->copy()->startOfDay(), $date->copy()->endOfDay()],
                'annual' => [$date->copy()->startOfYear(), $date->copy()->endOfYear()],
                default => [$date->copy()->startOfMonth(), $date->copy()->endOfMonth()],
            };
        }

        return [$from, $to, $period];
    }

    private function safeSpreadsheetText(string $value): string
    {
        return preg_match('/^\s*[=+\-@]/', $value) === 1 ? "'".$value : $value;
    }
}
