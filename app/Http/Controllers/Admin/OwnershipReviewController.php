<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\CertificateBrandingUnavailableException;
use App\Http\Controllers\Controller;
use App\Models\ShareholderApplication;
use App\Services\CertificateIssuanceService;
use App\Services\OwnershipApprovalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OwnershipReviewController extends Controller
{
    public function index(): View
    {
        $applications = ShareholderApplication::query()
            ->whereIn('status', ['payment_approved', 'ownership_pending'])
            ->with([
                'shareholderProfile.user',
                'department',
                'shareholderLevel',
                'allocationRule.currentApproval',
                'ownershipApprovals.reviewer',
                'paymentTransactions.reconciliations',
            ])
            ->latest('submitted_at')
            ->paginate(20);

        return view('admin.ownership-reviews.index', compact('applications'));
    }

    public function review(
        Request $request,
        ShareholderApplication $application,
        OwnershipApprovalService $reviews,
        CertificateIssuanceService $certificates,
    ): RedirectResponse {
        $validated = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'reason' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        $result = $reviews->review(
            $application,
            $request->user(),
            $validated['decision'],
            $validated['reason'],
            $request->ip(),
        );

        if ($result->ownershipRecord === null) {
            $status = $result->applicationStatus === 'rejected'
                ? 'ownership-review-rejected'
                : 'ownership-review-awaiting-approval';

            return redirect()->route('admin.ownership-reviews.index')->with('status', $status);
        }

        $certificate = $certificates->createPending($result->ownershipRecord, $request->user());

        try {
            $certificates->issuePending($certificate, $request->user(), $request->ip());
        } catch (CertificateBrandingUnavailableException $exception) {
            return redirect()
                ->route('admin.ownership-reviews.index')
                ->with('status', 'ownership-approved-certificate-pending-assets')
                ->with('certificate-setup-message', $exception->getMessage());
        }

        return redirect()
            ->route('admin.ownership-reviews.index')
            ->with('status', 'ownership-approved-certificate-issued');
    }
}
