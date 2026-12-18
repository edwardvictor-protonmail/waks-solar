<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\CertificateBrandingUnavailableException;
use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Services\CertificateIssuanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CertificateManagementController extends Controller
{
    public function index(): View
    {
        $certificates = Certificate::query()
            ->with([
                'ownershipRecord.application.shareholderProfile.user',
                'ownershipRecord.department',
                'ownershipRecord.shareholderLevel',
                'statusHistory',
            ])
            ->latest()
            ->paginate(20);

        return view('admin.certificates.index', compact('certificates'));
    }

    public function issue(
        Request $request,
        Certificate $certificate,
        CertificateIssuanceService $issuance,
    ): RedirectResponse {
        try {
            $issuance->issuePending($certificate, $request->user(), $request->ip());
        } catch (CertificateBrandingUnavailableException $exception) {
            throw ValidationException::withMessages(['certificate' => $exception->getMessage()]);
        }

        return redirect()->route('admin.certificates.index')->with('status', 'certificate-issued');
    }

    public function replace(
        Request $request,
        Certificate $certificate,
        CertificateIssuanceService $issuance,
    ): RedirectResponse {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:2000'],
        ]);
        $replacement = $issuance->createReplacement($certificate, $request->user(), $validated['reason']);

        try {
            $issuance->issuePending($replacement, $request->user(), $request->ip());
        } catch (CertificateBrandingUnavailableException $exception) {
            throw ValidationException::withMessages(['certificate' => $exception->getMessage()]);
        }

        return redirect()->route('admin.certificates.index')->with('status', 'certificate-replaced');
    }

    public function revoke(
        Request $request,
        Certificate $certificate,
        CertificateIssuanceService $issuance,
    ): RedirectResponse {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:2000'],
        ]);
        $issuance->revoke($certificate, $request->user(), $validated['reason'], $request->ip());

        return redirect()->route('admin.certificates.index')->with('status', 'certificate-revoked');
    }

    public function expire(
        Request $request,
        Certificate $certificate,
        CertificateIssuanceService $issuance,
    ): RedirectResponse {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:2000'],
        ]);
        $issuance->expire($certificate, $request->user(), $validated['reason'], $request->ip());

        return redirect()->route('admin.certificates.index')->with('status', 'certificate-expired');
    }

    public function download(Certificate $certificate): StreamedResponse
    {
        abort_unless(
            $certificate->status === 'issued'
                && $certificate->document_path !== null
                && Storage::disk(config('certificates.storage_disk'))->exists($certificate->document_path),
            404,
        );

        return Storage::disk(config('certificates.storage_disk'))->download(
            $certificate->document_path,
            $certificate->certificate_number.'.pdf',
        );
    }
}
