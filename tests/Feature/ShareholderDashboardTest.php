<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Models\Department;
use App\Models\DistributionRecord;
use App\Models\FinancialEntry;
use App\Models\OwnershipApproval;
use App\Models\OwnershipRecord;
use App\Models\PaymentProviderEvent;
use App\Models\PaymentReconciliation;
use App\Models\PaymentTransaction;
use App\Models\ShareholderApplication;
use App\Models\ShareholderLevel;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class ShareholderDashboardTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        config(['auth.email_verification_required' => true]);
    }

    public function test_dashboard_totals_only_include_provider_verified_reconciled_payments_and_approved_ownership(): void
    {
        $user = $this->shareholder();
        $first = $this->application($user, 'ownership_approved', 1_234_567);
        $this->payment($first, 'successful', 'reconciled');
        $this->ownership($first);

        $second = $this->application($user, 'awaiting_payment', 800_000);
        $this->payment($second, 'reversed', 'reconciled');
        $this->payment($second, 'successful', 'pending');

        $otherUser = $this->shareholder();
        $otherApplication = $this->application($otherUser, 'ownership_approved', 7_000_000);
        $this->payment($otherApplication, 'successful', 'reconciled');
        $this->ownership($otherApplication);

        $this->actingAs($user)
            ->get(route('shareholder.dashboard'))
            ->assertOk()
            ->assertSee('₦12,345.67')
            ->assertSee('₦12,345.67')
            ->assertSee('Approved ownership')
            ->assertSee('1 record')
            ->assertSee('Departments joined')
            ->assertSee($first->reference)
            ->assertDontSee($otherApplication->reference)
            ->assertViewHas('verifiedContributionKobo', 1_234_567)
            ->assertViewHas('approvedOwnershipContributionKobo', 1_234_567)
            ->assertViewHas('approvedOwnershipCount', 1)
            ->assertViewHas('departmentCount', 2);
    }

    public function test_shareholder_pages_and_certificate_downloads_are_scoped_to_the_owner(): void
    {
        Storage::fake('private');
        $owner = $this->shareholder();
        $application = $this->application($owner, 'ownership_approved', 500_000);
        $ownership = $this->ownership($application);
        $certificate = $this->certificate($ownership, 'issued');
        Storage::disk('private')->put($certificate->document_path, 'private PDF contents');

        $other = $this->shareholder();
        $otherApplication = $this->application($other, 'ownership_approved', 900_000);
        $otherOwnership = $this->ownership($otherApplication);
        $otherCertificate = $this->certificate($otherOwnership, 'issued');
        Storage::disk('private')->put($otherCertificate->document_path, 'other private PDF contents');

        $this->actingAs($owner)
            ->get(route('shareholder.dashboard.departments'))
            ->assertOk()
            ->assertSee($application->department->name)
            ->assertDontSee($otherApplication->department->name);

        $this->actingAs($other)
            ->get(route('shareholder.dashboard.department', $application->reference))
            ->assertNotFound();

        $this->actingAs($owner)
            ->get(route('shareholder.dashboard.certificates'))
            ->assertOk()
            ->assertSee($certificate->certificate_number)
            ->assertDontSee($otherCertificate->certificate_number);

        $this->actingAs($other)
            ->get(route('certificates.download', $certificate))
            ->assertNotFound();

        $this->actingAs($owner)
            ->get(route('certificates.download', $certificate))
            ->assertOk();
    }

    public function test_payment_history_filters_to_owned_applications_and_distributions_are_approved_records_only(): void
    {
        $user = $this->shareholder();
        $application = $this->application($user, 'ownership_approved', 500_000);
        $this->ownership($application);
        $paid = $this->payment($application, 'successful', 'reconciled');
        $failed = $this->payment($application, 'failed', 'pending');
        $this->createDistribution($application->department, 'DIST-APPROVED-'.Str::upper(Str::random(8)), 'approved');
        $this->createDistribution($application->department, 'DIST-PENDING-'.Str::upper(Str::random(8)), 'pending');

        $other = $this->shareholder();
        $otherApplication = $this->application($other, 'ownership_approved', 1_000_000);
        $otherPayment = $this->payment($otherApplication, 'successful', 'reconciled');

        $this->actingAs($user)
            ->get(route('shareholder.dashboard.payments', ['status' => 'failed']))
            ->assertOk()
            ->assertSee($failed->reference)
            ->assertDontSee($paid->reference)
            ->assertDontSee($otherPayment->reference);

        $this->actingAs($user)
            ->get(route('shareholder.dashboard.payments', ['q' => $paid->reference]))
            ->assertOk()
            ->assertSee($paid->reference)
            ->assertDontSee($failed->reference)
            ->assertDontSee($otherPayment->reference);

        $this->actingAs($user)
            ->get(route('shareholder.dashboard.distributions'))
            ->assertOk()
            ->assertSee('DIST-APPROVED-')
            ->assertDontSee('DIST-PENDING-')
            ->assertSee('not a calculation or confirmation of your individual entitlement');
    }

    public function test_notifications_are_private_actionable_and_empty_pages_render(): void
    {
        $owner = $this->shareholder();
        $application = $this->application($owner, 'awaiting_payment', 500_000);
        $notificationId = (string) Str::uuid();
        DB::table('notifications')->insert([
            'id' => $notificationId,
            'type' => 'shareholder.application',
            'notifiable_type' => User::class,
            'notifiable_id' => $owner->id,
            'data' => json_encode([
                'title' => 'Application update',
                'message' => 'Your application has an update.',
                'application_reference' => $application->reference,
            ], JSON_THROW_ON_ERROR),
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $other = $this->shareholder();
        $this->actingAs($owner)
            ->get(route('shareholder.dashboard.notifications'))
            ->assertOk()
            ->assertSee('Application update')
            ->assertSee('Unread');

        $this->actingAs($owner)
            ->post(route('shareholder.dashboard.notifications.read', $notificationId))
            ->assertRedirect(route('applications.show', $application->reference));
        $this->assertNotNull(DB::table('notifications')->where('id', $notificationId)->value('read_at'));

        $this->actingAs($other)
            ->post(route('shareholder.dashboard.notifications.read', $notificationId))
            ->assertNotFound();

        $emptyUser = $this->shareholder();
        $this->actingAs($emptyUser)
            ->get(route('shareholder.dashboard'))
            ->assertOk()
            ->assertSee('No transactions yet')
            ->assertSee('You’re all caught up');

        foreach ([
            route('shareholder.dashboard.departments') => 'No department activity yet',
            route('shareholder.dashboard.payments') => 'No matching transactions',
            route('shareholder.dashboard.certificates') => 'No certificates available',
            route('shareholder.dashboard.distributions') => 'No approved distributions recorded',
            route('shareholder.dashboard.notifications') => 'You’re all caught up',
        ] as $url => $emptyState) {
            $this->get($url)->assertOk()->assertSee($emptyState);
        }
    }

    public function test_dashboard_requires_a_verified_authenticated_shareholder(): void
    {
        $this->get(route('shareholder.dashboard'))
            ->assertRedirect(route('login'));

        $unverified = User::factory()->unverified()->create();
        $this->actingAs($unverified)
            ->get(route('shareholder.dashboard'))
            ->assertRedirect(route('verification.notice'));
    }

    private function shareholder(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->shareholderProfile()->create([
            'shareholder_number' => 'WS-'.Str::upper(Str::random(12)),
            'status' => 'verified',
            'phone_verified_at' => now(),
        ]);

        return $user;
    }

    private function application(User $user, string $status, int $amountKobo): ShareholderApplication
    {
        $department = Department::create([
            'name' => 'Dashboard Department '.Str::upper(Str::random(8)),
            'slug' => 'dashboard-'.Str::lower(Str::random(10)),
            'description' => 'Department for dashboard tests.',
            'status' => 'active',
            'is_published' => true,
        ]);
        $level = ShareholderLevel::create([
            'code' => 'level-'.Str::lower(Str::random(10)),
            'name' => 'Dashboard Level '.Str::upper(Str::random(8)),
            'amount_kobo' => $amountKobo,
            'currency' => 'NGN',
            'is_enabled' => true,
        ]);

        return ShareholderApplication::create([
            'reference' => 'WSA-'.Str::upper((string) Str::ulid()),
            'shareholder_profile_id' => $user->shareholderProfile->id,
            'applicant_name_snapshot' => $user->name,
            'shareholder_number_snapshot' => $user->shareholderProfile->shareholder_number,
            'department_id' => $department->id,
            'shareholder_level_id' => $level->id,
            'amount_kobo' => $amountKobo,
            'currency' => 'NGN',
            'status' => $status,
            'submitted_at' => now(),
        ]);
    }

    private function payment(
        ShareholderApplication $application,
        string $status,
        string $reconciliationStatus,
    ): PaymentTransaction {
        $isVerified = in_array($status, ['successful', 'confirmed'], true);
        $payment = PaymentTransaction::create([
            'shareholder_application_id' => $application->id,
            'reference' => 'PAY-'.Str::upper((string) Str::ulid()),
            'amount_kobo' => $application->amount_kobo,
            'currency' => $application->currency,
            'provider' => 'sandbox',
            'provider_reference' => 'SBX-'.Str::upper(Str::random(12)),
            'payment_method' => 'sandbox',
            'status' => $status,
            'reconciliation_status' => $reconciliationStatus,
            'confirmed_at' => $isVerified ? now() : null,
            'verified_at' => $isVerified ? now() : null,
        ]);

        if ($isVerified) {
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
        }

        if ($reconciliationStatus === 'reconciled') {
            $reviewer = User::factory()->create(['email_verified_at' => now()]);
            PaymentReconciliation::create([
                'payment_transaction_id' => $payment->id,
                'reviewed_by' => $reviewer->id,
                'status' => 'reconciled',
                'notes' => 'Reviewed for dashboard test.',
                'reconciled_at' => now(),
            ]);
        }

        return $payment;
    }

    private function ownership(ShareholderApplication $application): OwnershipRecord
    {
        $approval = OwnershipApproval::create([
            'shareholder_application_id' => $application->id,
            'decision' => 'approved',
            'reason' => 'Approved test allocation.',
            'decided_at' => now(),
        ]);

        return OwnershipRecord::create([
            'shareholder_application_id' => $application->id,
            'ownership_approval_id' => $approval->id,
            'shareholder_profile_id' => $application->shareholder_profile_id,
            'department_id' => $application->department_id,
            'shareholder_level_id' => $application->shareholder_level_id,
            'contribution_amount_kobo' => $application->amount_kobo,
            'currency' => $application->currency,
            'ownership_units' => '10.00000000',
            'status' => 'approved',
            'approved_at' => now(),
        ]);
    }

    private function certificate(OwnershipRecord $ownership, string $status): Certificate
    {
        return Certificate::create([
            'ownership_record_id' => $ownership->id,
            'certificate_number' => 'WSC-'.Str::upper(Str::random(12)),
            'verification_token_hash' => hash('sha256', Str::random(64)),
            'document_path' => 'certificates/'.Str::random(16).'.pdf',
            'status' => $status,
            'issued_at' => $status === 'issued' ? now() : null,
        ]);
    }

    private function createDistribution(Department $department, string $reference, string $status): DistributionRecord
    {
        $financialEntry = FinancialEntry::create([
            'department_id' => $department->id,
            'entry_type' => 'distribution',
            'direction' => 'outflow',
            'amount_kobo' => 100_000,
            'currency' => 'NGN',
            'reference' => 'FIN-'.Str::upper(Str::random(12)),
            'description' => 'Department distribution test record.',
            'status' => 'posted',
            'effective_at' => now(),
        ]);

        return DistributionRecord::create([
            'department_id' => $department->id,
            'financial_entry_id' => $financialEntry->id,
            'reference' => $reference,
            'status' => $status,
            'approval_basis' => $status === 'approved' ? 'Formal approval recorded.' : null,
            'approved_at' => $status === 'approved' ? now() : null,
            'distributed_at' => $status === 'approved' ? now() : null,
        ]);
    }
}
