<?php

namespace App\Http\Controllers;

use App\Enums\ShareholderApplicationStatus;
use App\Models\Department;
use App\Models\DepartmentOffering;
use App\Models\ShareholderApplication;
use App\Models\ShareholderProfile;
use App\Services\PublicDepartmentOfferingService;
use App\Services\ShareholderApplicationStatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ShareholderApplicationController extends Controller
{
    public function index(Request $request): View
    {
        $profile = $request->user()->shareholderProfile()->firstOrFail();
        $applications = $profile->applications()
            ->with(['department', 'shareholderLevel'])
            ->latest()
            ->paginate(10);

        return view('pages.applications.index', compact('applications'));
    }

    public function create(
        Request $request,
        Department $department,
        DepartmentOffering $offering,
        PublicDepartmentOfferingService $publicOfferings,
    ): View {
        abort_unless($department->status === 'active' && $department->is_published, 404);
        $eligibleOffering = $publicOfferings->findForDepartment($department, $offering->id);
        abort_if($eligibleOffering === null, 404);

        $submissionKey = (string) Str::uuid();

        return view('pages.applications.create', [
            'department' => $department,
            'offering' => $eligibleOffering,
            'terms' => $eligibleOffering->termsVersion,
            'submissionKey' => $submissionKey,
            'profile' => $request->user()->shareholderProfile()->firstOrFail(),
        ]);
    }

    public function store(
        Request $request,
        Department $department,
        DepartmentOffering $offering,
        ShareholderApplicationStatusService $statuses,
    ): RedirectResponse {
        $validated = $request->validate([
            'submission_key' => ['required', 'uuid'],
            'terms_version_id' => ['required', 'integer'],
            'terms_sha256' => ['required', 'string', 'size:64'],
            'terms_accepted' => ['accepted'],
        ]);
        $profile = $request->user()->shareholderProfile()->firstOrFail();

        $application = DB::transaction(function () use ($department, $offering, $profile, $request, $validated, $statuses): ShareholderApplication {
            $lockedProfile = ShareholderProfile::query()
                ->lockForUpdate()
                ->findOrFail($profile->id);

            $retry = ShareholderApplication::query()
                ->where('submission_key', $validated['submission_key'])
                ->first();

            if ($retry !== null) {
                if ($retry->shareholder_profile_id !== $lockedProfile->id) {
                    throw ValidationException::withMessages([
                        'submission_key' => 'This submission key has already been used. Reload the application and try again.',
                    ]);
                }

                return $retry;
            }

            $existing = $lockedProfile->applications()
                ->where('department_id', $department->id)
                ->where('shareholder_level_id', $offering->shareholder_level_id)
                ->whereIn('status', ShareholderApplicationStatus::ACTIVE)
                ->latest()
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            $lockedDepartment = Department::query()
                ->lockForUpdate()
                ->findOrFail($department->id);

            abort_unless($lockedDepartment->status === 'active' && $lockedDepartment->is_published, 404);

            $eligibleOffering = DepartmentOffering::query()
                ->whereKey($offering->id)
                ->where('department_id', $lockedDepartment->id)
                ->publiclyAvailable()
                ->with(['shareholderLevel', 'termsVersion', 'allocationRule.currentApproval'])
                ->lockForUpdate()
                ->first();

            abort_if(
                $eligibleOffering === null
                    || ! $eligibleOffering->termsVersion->hasValidContentDigest()
                    || ! $eligibleOffering->allocationRule->isCurrentlyApproved(),
                404,
            );

            if ((int) $validated['terms_version_id'] !== $eligibleOffering->terms_version_id
                || ! hash_equals($eligibleOffering->termsVersion->content_sha256, $validated['terms_sha256'])) {
                throw ValidationException::withMessages([
                    'terms_accepted' => 'The approved terms changed. Review the current terms and submit again.',
                ]);
            }

            $application = $lockedProfile->applications()->create([
                'reference' => 'WSA-'.Str::upper((string) Str::ulid()),
                'applicant_name_snapshot' => $request->user()->name,
                'shareholder_number_snapshot' => $lockedProfile->shareholder_number,
                'department_id' => $lockedDepartment->id,
                'shareholder_level_id' => $eligibleOffering->shareholder_level_id,
                'department_offering_id' => $eligibleOffering->id,
                'allocation_rule_id' => $eligibleOffering->allocation_rule_id,
                'terms_version_id' => $eligibleOffering->terms_version_id,
                'terms_version_snapshot' => $eligibleOffering->termsVersion->version,
                'terms_sha256_snapshot' => $eligibleOffering->termsVersion->content_sha256,
                'submission_key' => $validated['submission_key'],
                'amount_kobo' => $eligibleOffering->amount_kobo,
                'currency' => $eligibleOffering->currency,
                'status' => ShareholderApplicationStatus::DRAFT,
                'submitted_at' => now(),
            ]);

            $application->statusHistory()->create([
                'changed_by' => $request->user()->id,
                'from_status' => null,
                'to_status' => ShareholderApplicationStatus::DRAFT,
                'note' => 'Application created.',
                'changed_at' => now(),
            ]);

            $application->termsAcceptances()->create([
                'user_id' => $request->user()->id,
                'terms_version_id' => $eligibleOffering->terms_version_id,
                'version_snapshot' => $eligibleOffering->termsVersion->version,
                'content_sha256_snapshot' => $eligibleOffering->termsVersion->content_sha256,
                'content_snapshot' => $eligibleOffering->termsVersion->content,
                'accepted_at' => now(),
                'ip_address' => $request->ip(),
            ]);

            $application = $statuses->transition(
                $application,
                ShareholderApplicationStatus::SUBMITTED,
                $request->user(),
            );

            return $statuses->transition(
                $application,
                ShareholderApplicationStatus::AWAITING_PAYMENT,
                $request->user(),
            );
        });

        return redirect()
            ->route('applications.show', $application->reference)
            ->with('status', 'Your application was submitted. No payment or ownership record has been created.');
    }

    public function show(Request $request, string $reference): View
    {
        $profile = $request->user()->shareholderProfile()->firstOrFail();
        $application = $profile->applications()
            ->where('reference', $reference)
            ->with([
                'department',
                'shareholderLevel',
                'paymentTransactions.statusHistory',
                'ownershipRecord.certificates' => fn ($query) => $query->latest('id'),
                'termsAcceptances' => fn ($query) => $query->latest('accepted_at'),
                'statusHistory' => fn ($query) => $query->orderBy('changed_at')->orderBy('id'),
            ])
            ->firstOrFail();

        return view('pages.applications.show', compact('application'));
    }

    public function cancel(
        Request $request,
        string $reference,
        ShareholderApplicationStatusService $statuses,
    ): RedirectResponse {
        $profile = $request->user()->shareholderProfile()->firstOrFail();
        $application = $profile->applications()->where('reference', $reference)->firstOrFail();

        $statuses->transition(
            $application,
            ShareholderApplicationStatus::CANCELLED,
            $request->user(),
            'Cancelled by shareholder.',
        );

        return redirect()
            ->route('applications.show', $reference)
            ->with('status', 'The application has been cancelled.');
    }
}
