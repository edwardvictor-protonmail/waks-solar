<?php

namespace App\Http\Controllers;

use App\Enums\PaymentTransactionStatus;
use App\Enums\ShareholderApplicationStatus;
use App\Models\Certificate;
use App\Models\DistributionRecord;
use App\Models\PaymentTransaction;
use App\Models\ShareholderApplication;
use App\Models\ShareholderProfile;
use App\Services\Payments\VerifiedPaymentEvidence;
use App\Services\FaceVerification\FaceVerificationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ShareholderDashboardController extends Controller
{
    public function index(
        Request $request,
        VerifiedPaymentEvidence $paymentEvidence,
        FaceVerificationService $faceVerification,
    ): View
    {
        $profile = $request->user()->shareholderProfile()->firstOrFail();
        $verifiedPayments = $this->verifiedPayments($profile, $paymentEvidence);
        $approvedOwnership = $profile->ownershipRecords()->where('status', 'approved');
        $identityStatus = $profile->identityVerifications()->latest('id')->value('status') ?? 'not_started';
        $departmentIds = $profile->applications()
            ->select('department_id')
            ->distinct()
            ->pluck('department_id')
            ->merge($profile->ownershipRecords()->where('status', 'approved')->pluck('department_id'))
            ->unique();

        $recentPayments = PaymentTransaction::query()
            ->whereHas('application', fn (Builder $query) => $query->where('shareholder_profile_id', $profile->id))
            ->with(['application.department', 'application.shareholderLevel'])
            ->latest('created_at')
            ->limit(5)
            ->get();

        $recentNotifications = $request->user()->notifications()->latest('created_at')->limit(5)->get();

        return view('shareholder.dashboard', [
            'profile' => $profile->load('user'),
            'identityStatus' => $identityStatus,
            'faceVerificationStatus' => $faceVerification->status($profile),
            'verifiedContributionKobo' => (int) $verifiedPayments->sum('amount_kobo'),
            'approvedOwnershipCount' => (clone $approvedOwnership)->count(),
            'approvedOwnershipContributionKobo' => (int) (clone $approvedOwnership)
                ->where('currency', 'NGN')
                ->sum('contribution_amount_kobo'),
            'departmentCount' => $departmentIds->count(),
            'pendingApplications' => $profile->applications()->whereIn('status', ShareholderApplicationStatus::ACTIVE)->count(),
            'approvedApplications' => $profile->applications()->where('status', ShareholderApplicationStatus::OWNERSHIP_APPROVED)->count(),
            'recentPayments' => $recentPayments,
            'recentNotifications' => $recentNotifications,
        ]);
    }

    public function departments(Request $request, VerifiedPaymentEvidence $paymentEvidence): View
    {
        $profile = $request->user()->shareholderProfile()->firstOrFail();
        $verifiedByApplication = $this->verifiedPayments($profile, $paymentEvidence)
            ->groupBy('shareholder_application_id')
            ->map(fn ($payments): int => (int) $payments->sum('amount_kobo'));

        $applications = $profile->applications()
            ->with(['department', 'shareholderLevel', 'ownershipRecord.certificates'])
            ->latest('created_at')
            ->paginate(12)
            ->through(function (ShareholderApplication $application) use ($verifiedByApplication): ShareholderApplication {
                $application->setAttribute(
                    'verified_contribution_kobo',
                    $verifiedByApplication->get($application->id, 0),
                );

                return $application;
            });

        return view('shareholder.departments', compact('applications'));
    }

    public function department(Request $request, string $reference, VerifiedPaymentEvidence $paymentEvidence): View
    {
        $profile = $request->user()->shareholderProfile()->firstOrFail();
        $application = $profile->applications()
            ->where('reference', $reference)
            ->with([
                'department',
                'shareholderLevel',
                'paymentTransactions.providerEvents',
                'paymentTransactions.reconciliations',
                'ownershipRecord.certificates',
                'statusHistory' => fn ($query) => $query->orderBy('changed_at')->orderBy('id'),
            ])
            ->firstOrFail();

        $verifiedContributionKobo = $application->paymentTransactions
            ->filter(fn (PaymentTransaction $payment): bool => $paymentEvidence->isVerifiedFor($payment, $application, true))
            ->sum('amount_kobo');

        return view('shareholder.department-show', compact('application', 'verifiedContributionKobo'));
    }

    public function payments(Request $request): View
    {
        $profile = $request->user()->shareholderProfile()->firstOrFail();
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in([...array_map(
                fn (PaymentTransactionStatus $status): string => $status->value,
                PaymentTransactionStatus::cases(),
            ), 'confirmed'])],
            'department_id' => ['nullable', 'integer'],
        ]);

        $payments = PaymentTransaction::query()
            ->whereHas('application', function (Builder $query) use ($profile, $filters): void {
                $query->where('shareholder_profile_id', $profile->id)
                    ->when(
                        $filters['department_id'] ?? null,
                        fn (Builder $applicationQuery, int $departmentId) => $applicationQuery->where('department_id', $departmentId),
                    );
            })
            ->where(function (Builder $query) use ($filters): void {
                if (! ($filters['q'] ?? null)) {
                    return;
                }

                $search = (string) $filters['q'];
                $term = '%'.$search.'%';
                $query
                    ->where('reference', 'like', $term)
                    ->orWhere('provider_reference', 'like', $term)
                    ->orWhereHas('application', function (Builder $applicationQuery) use ($term): void {
                        $applicationQuery
                            ->where('reference', 'like', $term)
                            ->orWhereHas('department', fn (Builder $departmentQuery) => $departmentQuery->where('name', 'like', $term))
                            ->orWhereHas('shareholderLevel', fn (Builder $levelQuery) => $levelQuery->where('name', 'like', $term));
                    });
            })
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->with(['application.department', 'application.shareholderLevel'])
            ->latest('created_at')
            ->paginate(15)
            ->withQueryString();

        $departments = $profile->applications()
            ->with('department:id,name')
            ->get()
            ->pluck('department')
            ->filter()
            ->unique('id')
            ->sortBy('name');

        return view('shareholder.payments', compact('payments', 'departments', 'filters'));
    }

    public function certificates(Request $request): View
    {
        $profile = $request->user()->shareholderProfile()->firstOrFail();
        $certificates = Certificate::query()
            ->whereHas('ownershipRecord', fn (Builder $query) => $query
                ->where('shareholder_profile_id', $profile->id)
                ->where('status', 'approved'))
            ->with(['ownershipRecord.department', 'ownershipRecord.shareholderLevel'])
            ->latest('created_at')
            ->paginate(12);

        return view('shareholder.certificates', compact('certificates'));
    }

    public function distributions(Request $request): View
    {
        $profile = $request->user()->shareholderProfile()->firstOrFail();
        $departmentIds = $profile->ownershipRecords()
            ->where('status', 'approved')
            ->select('department_id');

        $distributions = DistributionRecord::query()
            ->whereIn('department_id', $departmentIds)
            ->where('status', 'approved')
            ->whereNotNull('approved_at')
            ->whereHas('financialEntry', fn (Builder $query) => $query->where('currency', 'NGN'))
            ->with(['department', 'financialEntry'])
            ->latest('approved_at')
            ->paginate(12);

        return view('shareholder.distributions', compact('distributions'));
    }

    /**
     * @return Collection<int, PaymentTransaction>
     */
    private function verifiedPayments(
        ShareholderProfile $profile,
        VerifiedPaymentEvidence $paymentEvidence,
    ): Collection {
        return PaymentTransaction::query()
            ->whereHas('application', fn (Builder $query) => $query->where('shareholder_profile_id', $profile->id))
            ->whereIn('status', ['successful', 'confirmed'])
            ->where('reconciliation_status', 'reconciled')
            ->where('currency', 'NGN')
            ->with(['application', 'providerEvents', 'reconciliations'])
            ->get()
            ->filter(fn (PaymentTransaction $payment): bool => $paymentEvidence->isVerifiedFor(
                $payment,
                $payment->application,
                true,
            ))
            ->values();
    }
}
