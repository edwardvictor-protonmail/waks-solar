<?php

namespace Tests\Feature;

use App\Enums\ShareholderApplicationStatus;
use App\Models\AllocationRule;
use App\Models\AllocationRuleApproval;
use App\Models\Department;
use App\Models\DepartmentOffering;
use App\Models\OwnershipApproval;
use App\Models\OwnershipRecord;
use App\Models\PaymentReconciliation;
use App\Models\PaymentTransaction;
use App\Models\ShareholderApplication;
use App\Models\ShareholderLevel;
use App\Models\TermsVersion;
use App\Models\User;
use App\Services\ShareholderApplicationStatusService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ShareholderApplicationWorkflowTest extends TestCase
{
    use DatabaseTransactions;

    public function test_application_submission_snapshots_identity_amount_and_terms_without_creating_payment_or_ownership(): void
    {
        [$department, $level, $terms, $offering, $rule] = $this->eligibleOffering();
        $user = $this->shareholder();
        $submissionKey = (string) Str::uuid();

        $this->actingAs($user)
            ->get(route('applications.create', [$department->slug, $offering->id]))
            ->assertOk()
            ->assertSee($terms->content)
            ->assertSee($level->name)
            ->assertSee($user->shareholderProfile->shareholder_number);

        $payload = $this->submissionPayload($submissionKey, $terms);
        $this->actingAs($user)
            ->post(route('applications.store', [$department->slug, $offering->id]), $payload)
            ->assertRedirect();

        $application = ShareholderApplication::query()->sole();
        $this->assertSame(ShareholderApplicationStatus::AWAITING_PAYMENT, $application->status);
        $this->assertSame($user->name, $application->applicant_name_snapshot);
        $this->assertSame($user->shareholderProfile->shareholder_number, $application->shareholder_number_snapshot);
        $this->assertSame($level->amount_kobo, $application->amount_kobo);
        $this->assertSame('NGN', $application->currency);
        $this->assertSame($rule->id, $application->allocation_rule_id);
        $this->assertSame($submissionKey, $application->submission_key);
        $this->assertSame(3, $application->statusHistory()->count());
        $this->assertSame($terms->content, $application->termsAcceptances()->sole()->content_snapshot);
        $this->assertSame($terms->content_sha256, $application->terms_sha256_snapshot);
        $this->assertSame(0, PaymentTransaction::count());
        $this->assertSame(0, OwnershipRecord::count());

        $this->actingAs($user)
            ->post(route('applications.store', [$department->slug, $offering->id]), $payload)
            ->assertRedirect(route('applications.show', $application->reference));
        $this->assertSame(1, ShareholderApplication::count());

        $otherShareholder = $this->shareholder();
        $this->actingAs($otherShareholder)
            ->from(route('applications.create', [$department->slug, $offering->id]))
            ->post(route('applications.store', [$department->slug, $offering->id]), $payload)
            ->assertRedirect(route('applications.create', [$department->slug, $offering->id]))
            ->assertSessionHasErrors('submission_key');
        $this->assertSame(1, ShareholderApplication::count());

        $level->update(['amount_kobo' => $level->amount_kobo + 100]);
        $this->assertSame(5_000_000, $application->fresh()->amount_kobo);
    }

    public function test_another_active_application_for_the_same_department_and_level_is_reused(): void
    {
        [$department, , $terms, $offering] = $this->eligibleOffering();
        $user = $this->shareholder();
        $this->actingAs($user)
            ->post(route('applications.store', [$department->slug, $offering->id]), $this->submissionPayload((string) Str::uuid(), $terms))
            ->assertRedirect();

        $existing = ShareholderApplication::query()->sole();
        $this->actingAs($user)
            ->post(route('applications.store', [$department->slug, $offering->id]), $this->submissionPayload((string) Str::uuid(), $terms))
            ->assertRedirect(route('applications.show', $existing->reference));

        $this->assertSame(1, ShareholderApplication::count());
    }

    public function test_unapproved_or_mismatched_terms_and_disabled_offers_cannot_be_submitted(): void
    {
        [$department, $level, $terms, $offering] = $this->eligibleOffering();
        $user = $this->shareholder();

        $this->actingAs($user)
            ->from(route('applications.create', [$department->slug, $offering->id]))
            ->post(route('applications.store', [$department->slug, $offering->id]), [
                ...$this->submissionPayload((string) Str::uuid(), $terms),
                'terms_sha256' => str_repeat('0', 64),
            ])
            ->assertRedirect(route('applications.create', [$department->slug, $offering->id]))
            ->assertSessionHasErrors('terms_accepted');

        $level->update(['is_enabled' => false]);
        $this->actingAs($user)
            ->get(route('applications.create', [$department->slug, $offering->id]))
            ->assertNotFound();

        $this->assertSame(0, ShareholderApplication::count());
    }

    public function test_offering_requires_intact_approved_terms_and_a_current_matching_allocation_rule(): void
    {
        [$department, , $terms, $offering, $rule] = $this->eligibleOffering();
        $user = $this->shareholder();

        $terms->update(['content' => 'Terms changed without a new approved digest.']);
        $this->actingAs($user)
            ->get(route('applications.create', [$department->slug, $offering->id]))
            ->assertNotFound();

        $terms->update([
            'content' => 'Official shareholder application terms for testing.',
            'content_sha256' => hash('sha256', 'Official shareholder application terms for testing.'),
            'status' => 'draft',
        ]);
        $this->actingAs($user)
            ->get(route('applications.create', [$department->slug, $offering->id]))
            ->assertNotFound();

        $terms->update(['status' => 'approved']);
        $otherDepartment = Department::create([
            'name' => 'Other Allocation Department',
            'slug' => 'other-allocation-'.Str::lower(Str::random(8)),
            'description' => 'A different department.',
            'status' => 'active',
            'is_published' => true,
        ]);
        $rule->update(['department_id' => $otherDepartment->id]);

        $this->actingAs($user)
            ->get(route('applications.create', [$department->slug, $offering->id]))
            ->assertNotFound();
        $this->assertSame(0, ShareholderApplication::count());
    }

    public function test_shareholder_cannot_view_or_cancel_another_users_application(): void
    {
        [$department, , $terms, $offering] = $this->eligibleOffering();
        $owner = $this->shareholder();
        $this->actingAs($owner)
            ->post(route('applications.store', [$department->slug, $offering->id]), $this->submissionPayload((string) Str::uuid(), $terms))
            ->assertRedirect();
        $application = ShareholderApplication::query()->sole();

        $otherShareholder = $this->shareholder();
        $this->actingAs($otherShareholder)
            ->get(route('applications.show', $application->reference))
            ->assertNotFound();
        $this->actingAs($otherShareholder)
            ->post(route('applications.cancel', $application->reference))
            ->assertNotFound();
    }

    public function test_payment_and_ownership_statuses_require_their_verified_records(): void
    {
        [$department, $level, $terms, $offering, $rule] = $this->eligibleOffering();
        $user = $this->shareholder();
        $this->actingAs($user)
            ->post(route('applications.store', [$department->slug, $offering->id]), $this->submissionPayload((string) Str::uuid(), $terms))
            ->assertRedirect();
        $application = ShareholderApplication::query()->sole();
        $statuses = app(ShareholderApplicationStatusService::class);

        try {
            $statuses->transition($application, ShareholderApplicationStatus::PAYMENT_RECEIVED, $user);
            $this->fail('A payment-less application must not move to payment received.');
        } catch (ValidationException) {
            $this->assertSame(ShareholderApplicationStatus::AWAITING_PAYMENT, $application->fresh()->status);
        }

        $payment = PaymentTransaction::create([
            'shareholder_application_id' => $application->id,
            'reference' => 'PAY-'.Str::upper((string) Str::ulid()),
            'amount_kobo' => $application->amount_kobo,
            'currency' => $application->currency,
            'provider' => 'test',
            'status' => 'confirmed',
            'reconciliation_status' => 'pending',
            'confirmed_at' => now(),
            'verified_at' => now(),
        ]);
        $application = $statuses->transition($application, ShareholderApplicationStatus::PAYMENT_RECEIVED, $user);
        $application = $statuses->transition($application, ShareholderApplicationStatus::AWAITING_ADMIN_REVIEW, $user);

        try {
            $statuses->transition($application, ShareholderApplicationStatus::PAYMENT_APPROVED, $user);
            $this->fail('An unreconciled payment must not be approved.');
        } catch (ValidationException) {
            $this->assertSame(ShareholderApplicationStatus::AWAITING_ADMIN_REVIEW, $application->fresh()->status);
        }

        $payment->update(['reconciliation_status' => 'reconciled']);
        PaymentReconciliation::create([
            'payment_transaction_id' => $payment->id,
            'status' => 'reconciled',
            'reconciled_at' => now(),
        ]);
        $application = $statuses->transition($application, ShareholderApplicationStatus::PAYMENT_APPROVED, $user);
        $application = $statuses->transition($application, ShareholderApplicationStatus::OWNERSHIP_PENDING, $user);

        try {
            $statuses->transition($application, ShareholderApplicationStatus::OWNERSHIP_APPROVED, $user);
            $this->fail('An application without an approved ownership record must not become ownership approved.');
        } catch (ValidationException) {
            $this->assertSame(ShareholderApplicationStatus::OWNERSHIP_PENDING, $application->fresh()->status);
        }

        $approval = OwnershipApproval::create([
            'shareholder_application_id' => $application->id,
            'allocation_rule_id' => $rule->id,
            'decision' => 'approved',
            'decided_at' => now(),
        ]);
        OwnershipRecord::create([
            'shareholder_application_id' => $application->id,
            'ownership_approval_id' => $approval->id,
            'shareholder_profile_id' => $user->shareholderProfile->id,
            'department_id' => $department->id,
            'shareholder_level_id' => $level->id,
            'contribution_amount_kobo' => $application->amount_kobo,
            'currency' => $application->currency,
            'status' => 'approved',
            'approved_at' => now(),
        ]);

        $application = $statuses->transition($application, ShareholderApplicationStatus::OWNERSHIP_APPROVED, $user);
        $this->assertSame(ShareholderApplicationStatus::OWNERSHIP_APPROVED, $application->status);
    }

    private function eligibleOffering(): array
    {
        $department = Department::create([
            'name' => 'Application Test Department',
            'slug' => 'application-test-'.Str::lower(Str::random(8)),
            'description' => 'Published department for workflow tests.',
            'status' => 'active',
            'is_published' => true,
        ]);
        $level = ShareholderLevel::create([
            'code' => 'test-'.Str::lower(Str::random(8)),
            'name' => 'Test Shareholder Level '.Str::upper(Str::random(4)),
            'amount_kobo' => 5_000_000,
            'currency' => 'NGN',
            'is_enabled' => true,
        ]);
        $content = 'Official shareholder application terms for testing.';
        $terms = TermsVersion::create([
            'terms_type' => 'shareholder_application',
            'version' => '1.0',
            'content' => $content,
            'content_sha256' => hash('sha256', $content),
            'status' => 'approved',
            'approved_at' => now(),
            'effective_at' => now()->subMinute(),
        ]);
        $rule = AllocationRule::create([
            'department_id' => $department->id,
            'version' => 1,
            'name' => 'Approved test rule',
            'status' => 'approved',
            'effective_at' => now()->subMinute(),
        ]);
        $ruleReviewer = User::factory()->create(['email_verified_at' => now()]);
        AllocationRuleApproval::create([
            'allocation_rule_id' => $rule->id,
            'reviewed_by' => $ruleReviewer->id,
            'decision' => 'approved',
            'decided_at' => now(),
        ]);
        $offering = DepartmentOffering::create([
            'department_id' => $department->id,
            'shareholder_level_id' => $level->id,
            'version' => 1,
            'amount_kobo' => $level->amount_kobo,
            'currency' => $level->currency,
            'terms_version_id' => $terms->id,
            'allocation_rule_id' => $rule->id,
            'status' => 'approved',
            'is_public' => true,
            'approved_at' => now(),
        ]);

        return [$department, $level, $terms, $offering, $rule];
    }

    private function shareholder(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->shareholderProfile()->create([
            'shareholder_number' => 'WS-'.Str::upper((string) Str::ulid()),
            'phone_number' => '+234800'.str_pad((string) $user->id, 6, '0', STR_PAD_LEFT),
            'status' => 'pending',
        ]);

        return $user;
    }

    private function submissionPayload(string $submissionKey, TermsVersion $terms): array
    {
        return [
            'submission_key' => $submissionKey,
            'terms_version_id' => $terms->id,
            'terms_sha256' => $terms->content_sha256,
            'terms_accepted' => '1',
        ];
    }
}
