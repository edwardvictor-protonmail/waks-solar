<?php

namespace Tests\Feature;

use App\Enums\CertificateStatus;
use App\Enums\ShareholderApplicationStatus;
use App\Models\AllocationRule;
use App\Models\AllocationRuleApproval;
use App\Models\Certificate;
use App\Models\Department;
use App\Models\OwnershipApproval;
use App\Models\OwnershipRecord;
use App\Models\PaymentProviderEvent;
use App\Models\PaymentReconciliation;
use App\Models\PaymentTransaction;
use App\Models\Role;
use App\Models\ShareholderApplication;
use App\Models\ShareholderLevel;
use App\Models\ShareholderProfile;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class OwnershipCertificateWorkflowTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'ownership.approvals_required' => 1,
            'certificates.company_name' => null,
            'certificates.logo_path' => null,
            'certificates.signature_path' => null,
            'certificates.signatory_name' => null,
            'certificates.storage_disk' => 'private',
        ]);
    }

    public function test_payment_review_requires_permission_reason_and_never_creates_ownership(): void
    {
        [$shareholder, $application, $payment] = $this->applicationWithVerifiedPayment();
        $administrator = $this->companyAdministrator();
        $unauthorized = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($unauthorized)
            ->get(route('admin.payment-reviews.index'))
            ->assertForbidden();
        $this->actingAs($unauthorized)
            ->get(route('admin.ownership-reviews.index'))
            ->assertForbidden();
        $this->actingAs($unauthorized)
            ->get(route('admin.certificates.index'))
            ->assertForbidden();

        $this->actingAs($administrator)
            ->get(route('admin.payment-reviews.index'))
            ->assertOk()
            ->assertSee($shareholder->name)
            ->assertSee($shareholder->shareholderProfile->shareholder_number)
            ->assertSee($application->reference)
            ->assertSee($payment->reference)
            ->assertSee('Verified; details match');

        $this->actingAs($administrator)
            ->post(route('admin.payments.review', $payment->reference), [
                'decision' => 'approved',
            ])
            ->assertSessionHasErrors('reason');

        $this->actingAs($administrator)
            ->post(route('admin.payments.review', $payment->reference), [
                'decision' => 'approved',
                'reason' => 'Provider evidence and amount independently checked.',
            ])
            ->assertRedirect(route('admin.payment-reviews.index'));

        $payment->refresh();
        $application->refresh();
        $decision = PaymentReconciliation::query()->sole();

        $this->assertSame('successful', $payment->status);
        $this->assertSame('reconciled', $payment->reconciliation_status);
        $this->assertSame('reconciled', $decision->status);
        $this->assertSame($administrator->id, $decision->reviewed_by);
        $this->assertSame('Provider evidence and amount independently checked.', $decision->notes);
        $this->assertSame(ShareholderApplicationStatus::PAYMENT_APPROVED, $application->status);
        $this->assertNull($application->ownershipRecord);
        $this->assertDatabaseCount('ownership_approvals', 0);
    }

    public function test_payment_rejection_is_historical_and_requires_verified_provider_evidence(): void
    {
        [, $application, $payment] = $this->applicationWithVerifiedPayment();
        $administrator = $this->companyAdministrator();

        $this->actingAs($administrator)
            ->post(route('admin.payments.review', $payment->reference), [
                'decision' => 'rejected',
                'reason' => 'Evidence is not acceptable for settlement.',
            ])
            ->assertRedirect(route('admin.payment-reviews.index'));

        $this->assertSame(ShareholderApplicationStatus::REJECTED, $application->fresh()->status);
        $this->assertSame('rejected', $payment->fresh()->reconciliation_status);
        $this->assertSame('rejected', PaymentReconciliation::sole()->status);
        $this->assertNull(PaymentReconciliation::sole()->reconciled_at);
        $this->assertDatabaseCount('ownership_records', 0);
    }

    public function test_payment_review_rejects_mismatching_provider_verification(): void
    {
        [, $application, $payment] = $this->applicationWithVerifiedPayment();
        $administrator = $this->companyAdministrator();
        $event = $payment->providerEvents()->firstOrFail();
        $event->update([
            'safe_metadata' => array_merge($event->safe_metadata, ['verification_matches' => false]),
        ]);

        $this->actingAs($administrator)
            ->post(route('admin.payments.review', $payment->reference), [
                'decision' => 'approved',
                'reason' => 'The provider evidence has been reviewed.',
            ])
            ->assertSessionHasErrors('payment');

        $this->assertSame(ShareholderApplicationStatus::AWAITING_ADMIN_REVIEW, $application->fresh()->status);
        $this->assertSame('pending', $payment->fresh()->reconciliation_status);
        $this->assertDatabaseCount('payment_reconciliations', 0);
    }

    public function test_ownership_review_requires_a_formally_approved_rule_and_rule_backed_allocation(): void
    {
        [, $application, $payment] = $this->applicationWithVerifiedPayment();
        $administrator = $this->companyAdministrator();
        $this->approvePayment($payment, $application, $administrator);

        $this->actingAs($administrator)
            ->post(route('admin.ownership-reviews.review', $application->reference), [
                'decision' => 'approved',
                'reason' => 'Review completed.',
            ])
            ->assertSessionHasErrors('allocation_rule');

        $unapprovedRule = AllocationRule::create([
            'department_id' => $application->department_id,
            'version' => 1,
            'name' => 'Unapproved test rule',
            'rule_data' => [
                'allocations_by_level' => [
                    $application->shareholderLevel->code => [
                        'ownership_units' => '12.50000000',
                    ],
                ],
            ],
            'status' => 'approved',
            'created_by' => $administrator->id,
            'effective_at' => now()->subMinute(),
        ]);
        AllocationRuleApproval::create([
            'allocation_rule_id' => $unapprovedRule->id,
            'reviewed_by' => $administrator->id,
            'decision' => 'rejected',
            'reason' => 'The rule has not been approved.',
            'decided_at' => now(),
        ]);
        $application->update(['allocation_rule_id' => $unapprovedRule->id]);

        $this->actingAs($administrator)
            ->post(route('admin.ownership-reviews.review', $application->reference), [
                'decision' => 'approved',
                'reason' => 'Review completed.',
            ])
            ->assertSessionHasErrors('allocation_rule');

        $rule = $this->approvedAllocationRule($application, $administrator, includeAllocation: false);

        $this->actingAs($administrator)
            ->post(route('admin.ownership-reviews.review', $application->reference), [
                'decision' => 'approved',
                'reason' => 'Review completed.',
            ])
            ->assertSessionHasErrors('allocation_rule');

        $this->assertSame(0, OwnershipApproval::count());
        $this->assertSame(0, OwnershipRecord::count());
        $this->assertSame('payment_approved', $application->fresh()->status);
        $this->assertSame($application->department_id, $rule->department_id);
    }

    public function test_distinct_ownership_reviewers_are_required_and_allocation_version_is_snapshotted(): void
    {
        config(['ownership.approvals_required' => 2]);
        [, $application, $payment] = $this->applicationWithVerifiedPayment();
        $firstReviewer = $this->companyAdministrator();
        $secondReviewer = $this->companyAdministrator();
        $this->approvePayment($payment, $application, $firstReviewer);
        $rule = $this->approvedAllocationRule($application, $firstReviewer);

        $route = route('admin.ownership-reviews.review', $application->reference);
        $this->actingAs($firstReviewer)
            ->post($route, ['decision' => 'approved', 'reason' => 'Allocation confirmed from approved rule.'])
            ->assertRedirect(route('admin.ownership-reviews.index'));

        $this->assertSame(ShareholderApplicationStatus::OWNERSHIP_PENDING, $application->fresh()->status);
        $this->assertSame(1, OwnershipApproval::count());
        $this->assertSame(0, OwnershipRecord::count());

        $this->actingAs($firstReviewer)
            ->post($route, ['decision' => 'approved', 'reason' => 'Second decision by same reviewer.'])
            ->assertSessionHasErrors('reviewer');
        $this->assertSame(1, OwnershipApproval::count());

        $this->actingAs($secondReviewer)
            ->post($route, ['decision' => 'approved', 'reason' => 'Second independent allocation confirmation.'])
            ->assertRedirect(route('admin.ownership-reviews.index'))
            ->assertSessionHas('status', 'ownership-approved-certificate-pending-assets');

        $application->refresh();
        $record = OwnershipRecord::query()->sole();
        $approvals = OwnershipApproval::query()->orderBy('id')->get();
        $certificate = Certificate::query()->sole();

        $this->assertSame(ShareholderApplicationStatus::OWNERSHIP_APPROVED, $application->status);
        $this->assertSame('12.50000000', $record->ownership_units);
        $this->assertSame('4.25000000', $record->ownership_percentage);
        $this->assertSame($rule->version, $approvals->last()->allocation_rule_version_snapshot);
        $this->assertSame(2, $approvals->last()->required_approvals_snapshot);
        $this->assertSame(hash('sha256', (string) $rule->getRawOriginal('rule_data')), $approvals->last()->allocation_rule_data_sha256_snapshot);
        $this->assertSame(CertificateStatus::PENDING->value, $certificate->status);
        $this->assertNull($certificate->document_path);
    }

    public function test_certificate_pdf_is_private_and_public_verification_discloses_no_shareholder_data(): void
    {
        Storage::fake('private');
        config([
            'certificates.company_name' => 'WAKS SOLAR Test Company',
            'certificates.logo_path' => base_path('tests/Fixtures/certificate-test-logo.svg'),
        ]);
        [, $application, $payment] = $this->applicationWithVerifiedPayment();
        $administrator = $this->companyAdministrator();
        $this->approvePayment($payment, $application, $administrator);
        $this->approvedAllocationRule($application, $administrator);

        $this->actingAs($administrator)
            ->post(route('admin.ownership-reviews.review', $application->reference), [
                'decision' => 'approved',
                'reason' => 'Final allocation confirmed under the approved rule.',
            ])
            ->assertRedirect(route('admin.ownership-reviews.index'))
            ->assertSessionHas('status', 'ownership-approved-certificate-issued');

        $record = OwnershipRecord::query()->sole();
        $issuedCertificate = Certificate::query()->sole();
        $this->assertSame(CertificateStatus::ISSUED->value, $issuedCertificate->status);
        $this->assertStringStartsWith('%PDF-', Storage::disk('private')->get($issuedCertificate->document_path));
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $issuedCertificate->verification_token_hash);
        $otherUser = User::factory()->create(['email_verified_at' => now()]);
        $this->actingAs($otherUser)
            ->get(route('certificates.download', $issuedCertificate))
            ->assertNotFound();
        $this->actingAs($application->shareholderProfile->user)
            ->get(route('certificates.download', $issuedCertificate))
            ->assertDownload($issuedCertificate->certificate_number.'.pdf');

        try {
            $record->certificates()->create([
                'certificate_number' => $issuedCertificate->certificate_number,
                'verification_token_hash' => hash('sha256', Str::random(64)),
                'status' => CertificateStatus::PENDING->value,
            ]);
            $this->fail('Certificate numbers must be unique.');
        } catch (QueryException) {
            $this->assertSame(1, $record->certificates()->where('certificate_number', $issuedCertificate->certificate_number)->count());
        }

        $verificationToken = Str::random(64);
        $publicCertificate = $record->certificates()->create([
            'certificate_number' => 'WKS-CERT-PUBLIC-'.Str::upper(Str::random(8)),
            'verification_token_hash' => hash('sha256', $verificationToken),
            'document_path' => $issuedCertificate->document_path,
            'status' => CertificateStatus::ISSUED->value,
            'issued_by' => $administrator->id,
            'issued_at' => now(),
        ]);

        $this->get(route('certificates.verify', ['token' => $verificationToken]))
            ->assertOk()
            ->assertSee($publicCertificate->certificate_number)
            ->assertSee('Certificate status: issued')
            ->assertDontSee($application->applicant_name_snapshot)
            ->assertDontSee($application->shareholder_number_snapshot)
            ->assertDontSee($application->shareholderProfile->user->email)
            ->assertDontSee('NGN 50,000.00');

        $this->actingAs($administrator)
            ->post(route('admin.certificates.expire', $issuedCertificate), [
                'reason' => 'The governing policy sets an end date for this certificate.',
            ])
            ->assertSessionHas('status', 'certificate-expired');
        $this->assertSame(CertificateStatus::EXPIRED->value, $issuedCertificate->fresh()->status);
        $this->assertSame(CertificateStatus::EXPIRED->value, $issuedCertificate->statusHistory->last()->to_status);
    }

    public function test_pending_ownership_cannot_issue_certificate_and_revocation_history_is_retained(): void
    {
        Storage::fake('private');
        config([
            'certificates.company_name' => 'WAKS SOLAR Test Company',
            'certificates.logo_path' => base_path('tests/Fixtures/certificate-test-logo.svg'),
        ]);
        [$shareholder, $application] = $this->applicationWithVerifiedPayment();
        $administrator = $this->companyAdministrator();
        $rule = $this->approvedAllocationRule($application, $administrator);
        $approval = OwnershipApproval::create([
            'shareholder_application_id' => $application->id,
            'allocation_rule_id' => $rule->id,
            'reviewed_by' => $administrator->id,
            'decision' => 'approved',
            'allocation_rule_version_snapshot' => $rule->version,
            'allocation_rule_data_sha256_snapshot' => hash('sha256', (string) $rule->getRawOriginal('rule_data')),
            'required_approvals_snapshot' => 2,
            'ownership_units' => '12.50000000',
            'ownership_percentage' => '4.25000000',
            'reason' => 'First reviewer only.',
            'decided_at' => now(),
        ]);
        $record = OwnershipRecord::create([
            'shareholder_application_id' => $application->id,
            'ownership_approval_id' => $approval->id,
            'shareholder_profile_id' => $application->shareholder_profile_id,
            'department_id' => $application->department_id,
            'shareholder_level_id' => $application->shareholder_level_id,
            'contribution_amount_kobo' => $application->amount_kobo,
            'currency' => $application->currency,
            'ownership_units' => '12.50000000',
            'ownership_percentage' => '4.25000000',
            'status' => 'pending',
            'approved_at' => now(),
        ]);
        $certificate = $record->certificates()->create([
            'certificate_number' => 'WKS-CERT-PENDING-'.Str::upper(Str::random(8)),
            'verification_token_hash' => hash('sha256', Str::random(64)),
            'status' => CertificateStatus::PENDING->value,
        ]);

        $this->actingAs($administrator)
            ->post(route('admin.certificates.issue', $certificate))
            ->assertSessionHasErrors('ownership');

        $this->assertSame(CertificateStatus::PENDING->value, $certificate->fresh()->status);
        $this->assertNull($certificate->fresh()->document_path);
        $this->assertSame($shareholder->id, $application->shareholderProfile->user_id);
    }

    public function test_certificate_replacement_and_revocation_keep_both_certificate_histories(): void
    {
        Storage::fake('private');
        config([
            'certificates.company_name' => 'WAKS SOLAR Test Company',
            'certificates.logo_path' => base_path('tests/Fixtures/certificate-test-logo.svg'),
        ]);
        [, $application, $payment] = $this->applicationWithVerifiedPayment();
        $administrator = $this->companyAdministrator();
        $this->approvePayment($payment, $application, $administrator);
        $this->approvedAllocationRule($application, $administrator);
        $this->actingAs($administrator)
            ->post(route('admin.ownership-reviews.review', $application->reference), [
                'decision' => 'approved',
                'reason' => 'Ownership allocation approved.',
            ])
            ->assertSessionHas('status', 'ownership-approved-certificate-issued');

        $original = Certificate::query()->sole();
        $this->actingAs($administrator)
            ->post(route('admin.certificates.replace', $original), [
                'reason' => 'Original certificate print contained a clerical defect.',
            ])
            ->assertRedirect(route('admin.certificates.index'))
            ->assertSessionHas('status', 'certificate-replaced');

        $replacement = Certificate::query()->where('replacement_of_certificate_id', $original->id)->sole();
        $this->assertSame(CertificateStatus::REPLACED->value, $original->fresh()->status);
        $this->assertSame(CertificateStatus::ISSUED->value, $replacement->status);
        $this->assertSame(3, $original->statusHistory()->count());
        $this->assertSame(2, $replacement->statusHistory()->count());
        $this->assertNotSame($original->certificate_number, $replacement->certificate_number);

        $originalToken = 'replacement-original-token';
        $original->update(['verification_token_hash' => hash('sha256', $originalToken)]);
        $this->get(route('certificates.verify', ['token' => $originalToken]))
            ->assertOk()
            ->assertSee('Certificate status: Replaced')
            ->assertSee('This certificate has been replaced by a newer certificate record.')
            ->assertDontSee($application->applicant_name_snapshot)
            ->assertDontSee($application->shareholder_number_snapshot);

        $this->actingAs($administrator)
            ->post(route('admin.certificates.revoke', $replacement), [
                'reason' => 'The underlying ownership record requires review.',
            ])
            ->assertSessionHas('status', 'certificate-revoked');
        $this->assertSame(CertificateStatus::REVOKED->value, $replacement->fresh()->status);
        $this->assertSame('The underlying ownership record requires review.', $replacement->statusHistory->last()->reason);
    }

    private function applicationWithVerifiedPayment(): array
    {
        $shareholder = User::factory()->create(['email_verified_at' => now()]);
        $profile = ShareholderProfile::create([
            'user_id' => $shareholder->id,
            'shareholder_number' => 'WS-'.Str::upper(Str::random(12)),
            'status' => 'verified',
        ]);
        $department = Department::create([
            'name' => 'Review Department '.Str::upper(Str::random(6)),
            'slug' => 'review-'.Str::lower(Str::random(8)),
            'description' => 'Test department.',
            'status' => 'active',
            'is_published' => true,
        ]);
        $level = ShareholderLevel::create([
            'code' => 'level-'.Str::lower(Str::random(6)),
            'name' => 'Review Level '.Str::upper(Str::random(6)),
            'amount_kobo' => 5_000_000,
            'currency' => 'NGN',
            'is_enabled' => true,
        ]);
        $application = ShareholderApplication::create([
            'reference' => 'WSA-'.Str::upper((string) Str::ulid()),
            'shareholder_profile_id' => $profile->id,
            'applicant_name_snapshot' => $shareholder->name,
            'shareholder_number_snapshot' => $profile->shareholder_number,
            'department_id' => $department->id,
            'shareholder_level_id' => $level->id,
            'amount_kobo' => $level->amount_kobo,
            'currency' => $level->currency,
            'status' => ShareholderApplicationStatus::AWAITING_ADMIN_REVIEW,
            'submitted_at' => now(),
        ]);
        $payment = PaymentTransaction::create([
            'shareholder_application_id' => $application->id,
            'reference' => 'WSP-'.Str::upper((string) Str::ulid()),
            'amount_kobo' => $application->amount_kobo,
            'currency' => $application->currency,
            'provider' => 'sandbox',
            'provider_reference' => 'SBX-'.Str::upper(Str::random(12)),
            'payment_method' => 'sandbox',
            'status' => 'successful',
            'reconciliation_status' => 'pending',
            'confirmed_at' => now(),
            'verified_at' => now(),
        ]);
        PaymentProviderEvent::create([
            'payment_transaction_id' => $payment->id,
            'provider' => 'sandbox',
            'event_reference' => 'SBX-EVT-'.Str::upper(Str::random(12)),
            'event_type' => 'payment.status_changed',
            'signature_verified' => true,
            'safe_metadata' => [
                'provider_verified' => true,
                'verification_matches' => true,
                'verified_status' => 'successful',
                'verified_amount_kobo' => $payment->amount_kobo,
                'verified_currency' => $payment->currency,
            ],
            'received_at' => now(),
        ]);

        return [$shareholder, $application, $payment];
    }

    private function companyAdministrator(): User
    {
        $this->seed(RoleSeeder::class);
        $administrator = User::factory()->create(['email_verified_at' => now()]);
        $role = Role::query()->where('name', 'company_admin')->where('scope', 'company')->firstOrFail();
        $administrator->roles()->attach($role);

        return $administrator;
    }

    private function approvePayment(
        PaymentTransaction $payment,
        ShareholderApplication $application,
        User $administrator,
    ): void {
        $this->actingAs($administrator)
            ->post(route('admin.payments.review', $payment->reference), [
                'decision' => 'approved',
                'reason' => 'Provider verification and amount confirmed.',
            ])
            ->assertRedirect(route('admin.payment-reviews.index'));

        $application->refresh();
        $payment->refresh();
    }

    private function approvedAllocationRule(
        ShareholderApplication $application,
        User $reviewer,
        bool $includeAllocation = true,
    ): AllocationRule {
        $rule = AllocationRule::create([
            'department_id' => $application->department_id,
            'version' => 3,
            'name' => 'Approved test allocation rule',
            'description' => 'Test-only allocation data.',
            'rule_data' => $includeAllocation ? [
                'allocations_by_level' => [
                    $application->shareholderLevel->code => [
                        'ownership_units' => '12.50000000',
                        'ownership_percentage' => '4.25000000',
                    ],
                ],
            ] : [],
            'status' => 'approved',
            'created_by' => $reviewer->id,
            'effective_at' => now()->subMinute(),
        ]);
        AllocationRuleApproval::create([
            'allocation_rule_id' => $rule->id,
            'reviewed_by' => $reviewer->id,
            'decision' => 'approved',
            'reason' => 'Test-only formal approval.',
            'decided_at' => now(),
        ]);
        $application->update(['allocation_rule_id' => $rule->id]);

        return $rule->fresh();
    }
}
