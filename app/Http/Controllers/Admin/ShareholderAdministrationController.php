<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\ShareholderProfile;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ShareholderAdministrationController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::in(['pending', 'verified', 'rejected', 'suspended'])],
        ]);

        $shareholders = ShareholderProfile::query()
            ->with('user:id,name,email')
            ->withCount(['identityVerifications as pending_identity_cases' => fn ($query) => $query->where('status', 'pending')])
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['q'] ?? null, function ($query, string $search): void {
                $term = '%'.$search.'%';
                $query->where(function ($query) use ($term): void {
                    $query->where('shareholder_number', 'like', $term)
                        ->orWhere('phone_number', 'like', $term)
                        ->orWhereHas('user', fn ($user) => $user->where('name', 'like', $term)->orWhere('email', 'like', $term));
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.shareholders.index', compact('shareholders', 'filters'));
    }

    public function show(ShareholderProfile $shareholder): View
    {
        $shareholder->load([
            'user:id,name,email,email_verified_at,created_at',
            'identityVerifications.documents',
            'statusHistory.actor:id,name',
        ]);

        return view('admin.shareholders.show', compact('shareholder'));
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->validatedExportFilters($request);
        $query = $this->shareholderExportQuery($filters);

        $filename = 'waks-solar-shareholders-'.now()->format('Ymd-His').'.csv';

        $this->recordExportAudit($request, $filters, 'csv');

        return response()->streamDownload(function () use ($query): void {
            $output = fopen('php://output', 'wb');
            fputcsv($output, [
                'Shareholder ID',
                'Name',
                'Email',
                'Phone',
                'Account status',
                'Phone verified',
                'Email verified',
            ]);

            $query->chunkById(500, function ($profiles) use ($output): void {
                foreach ($profiles as $profile) {
                    fputcsv($output, [
                        $profile->shareholder_number,
                        $this->safeSpreadsheetText($profile->user?->name ?? ''),
                        $this->safeSpreadsheetText($profile->user?->email ?? ''),
                        $this->safeSpreadsheetText($profile->phone_number ?? ''),
                        str_replace('_', ' ', $profile->status),
                        $profile->phone_verified_at ? 'yes' : 'no',
                        $profile->user && $profile->user->hasVerifiedEmail() ? 'yes' : 'no',
                    ]);
                }
            });

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function exportPdf(Request $request): Response
    {
        $filters = $this->validatedExportFilters($request);
        $shareholders = $this->shareholderExportQuery($filters)->get();
        $filename = 'waks-solar-shareholders-'.now()->format('Ymd-His').'.pdf';

        $this->recordExportAudit($request, $filters, 'pdf');

        return Pdf::loadView('admin.shareholders.export-pdf', [
            'shareholders' => $shareholders,
            'generatedAt' => now(),
        ])->setPaper('a4', 'landscape')->download($filename);
    }

    private function validatedExportFilters(Request $request): array
    {
        return $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::in(['pending', 'verified', 'rejected', 'suspended'])],
        ]);
    }

    private function shareholderExportQuery(array $filters): Builder
    {
        return ShareholderProfile::query()
            ->with('user:id,name,email')
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['q'] ?? null, function ($query, string $search): void {
                $term = '%'.$search.'%';
                $query->where(function ($query) use ($term): void {
                    $query->where('shareholder_number', 'like', $term)
                        ->orWhere('phone_number', 'like', $term)
                        ->orWhereHas('user', fn ($user) => $user
                            ->where('name', 'like', $term)
                            ->orWhere('email', 'like', $term));
                });
            })
            ->orderBy('shareholder_number');
    }

    private function recordExportAudit(Request $request, array $filters, string $format): void
    {
        AuditLog::create([
            'actor_id' => $request->user()->id,
            'event' => 'administrator.shareholder_export',
            'auditable_type' => ShareholderProfile::class,
            'auditable_id' => 0,
            'metadata' => [
                'format' => $format,
                'filters' => $filters,
            ],
            'ip_address' => $request->ip(),
            'occurred_at' => now(),
        ]);
    }

    private function safeSpreadsheetText(string $value): string
    {
        return preg_match('/^\s*[=+\-@]/', $value) === 1 ? "'".$value : $value;
    }

    public function status(Request $request, ShareholderProfile $shareholder): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', Rule::in(['suspend', 'restore'])],
            'reason' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $shareholder, $validated): void {
            $profile = ShareholderProfile::query()->lockForUpdate()->findOrFail($shareholder->id);
            $fromStatus = $profile->status;

            if ($validated['action'] === 'suspend') {
                if ((int) $profile->user_id === (int) $request->user()->id) {
                    throw ValidationException::withMessages(['action' => 'You cannot restrict your own administrator account.']);
                }
                if ($fromStatus === 'suspended') {
                    throw ValidationException::withMessages(['action' => 'This shareholder account is already restricted.']);
                }
                $toStatus = 'suspended';
            } else {
                if ($fromStatus !== 'suspended') {
                    throw ValidationException::withMessages(['action' => 'Only a restricted account can be restored.']);
                }
                $toStatus = $profile->statusHistory()
                    ->where('to_status', 'suspended')
                    ->latest('changed_at')
                    ->value('from_status') ?? 'pending';
            }

            $profile->update(['status' => $toStatus]);
            $profile->statusHistory()->create([
                'changed_by' => $request->user()->id,
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
                'reason' => trim($validated['reason']),
                'changed_at' => now(),
            ]);
            AuditLog::create([
                'actor_id' => $request->user()->id,
                'event' => $validated['action'] === 'suspend'
                    ? 'shareholder.account.suspended'
                    : 'shareholder.account.restored',
                'auditable_type' => ShareholderProfile::class,
                'auditable_id' => $profile->id,
                'metadata' => [
                    'from_status' => $fromStatus,
                    'to_status' => $toStatus,
                    'reason' => trim($validated['reason']),
                ],
                'ip_address' => $request->ip(),
                'occurred_at' => now(),
            ]);
        });

        return redirect()
            ->route('admin.shareholders.show', $shareholder)
            ->with('status', 'shareholder-status-updated');
    }
}
