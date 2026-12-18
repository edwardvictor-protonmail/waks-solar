<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\DepartmentManagerAssignment;
use App\Models\DistributionRecord;
use App\Models\FinancialEntry;
use App\Models\OwnershipApproval;
use App\Models\Role;
use App\Models\ShareholderApplication;
use App\Models\ShareholderLevel;
use App\Models\OwnershipRecord;
use App\Models\User;
use App\Services\DepartmentFinancialSummaryService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class DepartmentFinanceManagementTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_finance_managers_are_limited_to_assigned_departments(): void
    {
        $department = $this->department('Assigned');
        $otherDepartment = $this->department('Unassigned');
        $manager = $this->financeManager($department);

        $this->actingAs($manager)
            ->get(route('departments.dashboard', $department->slug))
            ->assertOk()
            ->assertSee($department->name);

        $this->actingAs($manager)
            ->get(route('departments.dashboard', $otherDepartment->slug))
            ->assertForbidden();

        $this->actingAs($manager)
            ->get(route('departments.dashboard.index'))
            ->assertOk()
            ->assertSee($department->name)
            ->assertDontSee($otherDepartment->name);
    }

    public function test_financial_entries_require_independent_review_and_reversals_preserve_history(): void
    {
        $department = $this->department('Ledger');
        $recorder = $this->financeManager($department);
        $reviewer = $this->financeManager($department);
        $entryUrl = route('departments.dashboard.financial-entries', $department->slug);

        $this->actingAs($recorder)
            ->post(route('departments.dashboard.financial-entries.store', $department->slug), [
                'entry_type' => 'income',
                'category' => 'Operating income',
                'amount' => '123.45',
                'description' => 'Verified department income for the current period.',
                'source_reference' => 'BANK-REF-001',
                'effective_at' => today()->format('Y-m-d'),
            ])
            ->assertRedirect($entryUrl);

        $entry = FinancialEntry::query()->where('department_id', $department->id)->firstOrFail();
        $this->assertSame(12_345, $entry->amount_kobo);
        $this->assertSame('pending', $entry->status);

        $reviewUrl = route('departments.dashboard.financial-entries.review', [
            'department' => $department->slug,
            'entry' => $entry->id,
        ]);
        $this->actingAs($recorder)
            ->from($entryUrl)
            ->post($reviewUrl, [
                'decision' => 'approved',
                'reason' => 'Independent approval for the income record.',
            ])
            ->assertSessionHasErrors('review');

        $this->actingAs($reviewer)
            ->post($reviewUrl, [
                'decision' => 'approved',
                'reason' => 'Independent approval for the income record.',
            ])
            ->assertRedirect($entryUrl);

        $entry->refresh();
        $this->assertSame('approved', $entry->status);
        $this->assertSame(
            12_345,
            app(DepartmentFinancialSummaryService::class)->totals($department)['reconciled_balance_kobo'],
        );

        $reverseUrl = route('departments.dashboard.financial-entries.reverse', [
            'department' => $department->slug,
            'entry' => $entry->id,
        ]);
        $this->actingAs($reviewer)
            ->post($reverseUrl, ['reason' => 'Correcting a duplicate income ledger entry.'])
            ->assertRedirect($entryUrl);

        $reversal = FinancialEntry::query()->where('reversal_of_id', $entry->id)->firstOrFail();
        $this->actingAs($recorder)
            ->post(route('departments.dashboard.financial-entries.review', [
                'department' => $department->slug,
                'entry' => $reversal->id,
            ]), [
                'decision' => 'approved',
                'reason' => 'Approved correction to the original ledger record.',
            ])
            ->assertRedirect($entryUrl);

        $this->assertSame(
            0,
            app(DepartmentFinancialSummaryService::class)->totals($department)['reconciled_balance_kobo'],
        );
        $this->assertDatabaseHas('financial_entry_status_histories', [
            'financial_entry_id' => $entry->id,
            'to_status' => 'approved',
        ]);
        $this->assertDatabaseHas('financial_entry_status_histories', [
            'financial_entry_id' => $reversal->id,
            'to_status' => 'approved',
        ]);
    }

    public function test_distribution_submission_is_blocked_until_an_approved_effective_policy_exists(): void
    {
        $department = $this->department('Distributions');
        $manager = $this->financeManager($department);

        $this->actingAs($manager)
            ->from(route('departments.dashboard.financial-entries', $department->slug))
            ->post(route('departments.dashboard.distributions.store', $department->slug), [
                'amount' => '500.00',
                'description' => 'Proposed department distribution record.',
            ])
            ->assertSessionHasErrors('distribution_policy');

        $this->assertSame(0, $department->distributions()->count());
    }

    public function test_approved_distributions_require_a_company_policy_and_can_be_reversed_with_history(): void
    {
        $department = $this->department('Policy');
        $recorder = $this->financeManager($department);
        $reviewer = $this->financeManager($department);
        $administrator = $this->companyAdministrator();

        $this->actingAs($recorder)
            ->post(route('departments.dashboard.distribution-policies.store', $department->slug), [
                'title' => 'Approved department distribution policy',
                'policy_text' => 'The company-approved process for recording department distributions.',
                'effective_at' => today()->format('Y-m-d'),
            ])
            ->assertRedirect();
        $policy = $department->distributionPolicies()->firstOrFail();

        $this->actingAs($administrator)
            ->post(route('admin.distribution-policies.review', $policy), [
                'decision' => 'approved',
                'reason' => 'Approved by an authorized company administrator.',
            ])
            ->assertRedirect(route('admin.distribution-policies.index'));

        $this->actingAs($recorder)
            ->post(route('departments.dashboard.distributions.store', $department->slug), [
                'amount' => '500.00',
                'description' => 'Department distribution approved under policy.',
            ])
            ->assertRedirect(route('departments.dashboard.financial-entries', $department->slug));

        $distribution = DistributionRecord::query()->where('department_id', $department->id)->firstOrFail();
        $entry = $distribution->financialEntry;
        $this->actingAs($reviewer)
            ->post(route('departments.dashboard.distributions.review', [
                'department' => $department->slug,
                'distribution' => $distribution->id,
            ]), [
                'decision' => 'approved',
                'reason' => 'Approved after independent department finance review.',
            ])
            ->assertRedirect();

        $this->assertSame('approved', $distribution->refresh()->status);
        $this->actingAs($reviewer)
            ->post(route('departments.dashboard.financial-entries.reverse', [
                'department' => $department->slug,
                'entry' => $entry->id,
            ]), ['reason' => 'Correcting an approved department distribution.'])
            ->assertRedirect();

        $reversal = FinancialEntry::query()->where('reversal_of_id', $entry->id)->firstOrFail();
        $this->actingAs($recorder)
            ->post(route('departments.dashboard.financial-entries.review', [
                'department' => $department->slug,
                'entry' => $reversal->id,
            ]), [
                'decision' => 'approved',
                'reason' => 'Approved correction to the recorded distribution.',
            ])
            ->assertRedirect();

        $this->assertSame('reversed', $distribution->refresh()->status);
        $this->assertDatabaseHas('distribution_status_histories', [
            'distribution_record_id' => $distribution->id,
            'from_status' => 'approved',
            'to_status' => 'reversed',
        ]);
        $this->actingAs($recorder)
            ->get(route('departments.dashboard.financial-entries', $department->slug))
            ->assertOk()
            ->assertSee($policy->title)
            ->assertSee('reversed');
    }

    public function test_department_shareholder_records_are_scoped_and_exclude_private_identity_fields(): void
    {
        $department = $this->department('Shareholders');
        $otherDepartment = $this->department('Other Shareholders');
        $manager = $this->financeManager($department);
        $level = ShareholderLevel::create([
            'code' => 'department-list-'.Str::lower(Str::random(8)),
            'name' => 'Department Test Level',
            'amount_kobo' => 5_000_000,
            'currency' => 'NGN',
            'is_enabled' => true,
        ]);
        $shareholder = User::factory()->create([
            'email_verified_at' => now(),
            'email' => 'private.department@example.test',
        ]);
        $profile = $shareholder->shareholderProfile()->create([
            'shareholder_number' => 'WS-DEPARTMENT-LIST',
            'phone_number' => '+2348099988776',
            'residential_address' => 'Private address that must not appear.',
            'status' => 'verified',
        ]);
        $application = ShareholderApplication::create([
            'reference' => 'WSA-DEPARTMENT-LIST',
            'shareholder_profile_id' => $profile->id,
            'applicant_name_snapshot' => 'Private Department Shareholder',
            'shareholder_number_snapshot' => $profile->shareholder_number,
            'department_id' => $department->id,
            'shareholder_level_id' => $level->id,
            'amount_kobo' => 5_000_000,
            'currency' => 'NGN',
            'status' => 'ownership_approved',
            'submitted_at' => now(),
        ]);
        ShareholderApplication::create([
            'reference' => 'WSA-OTHER-DEPARTMENT',
            'shareholder_profile_id' => $profile->id,
            'applicant_name_snapshot' => 'Private Department Shareholder',
            'shareholder_number_snapshot' => $profile->shareholder_number,
            'department_id' => $otherDepartment->id,
            'shareholder_level_id' => $level->id,
            'amount_kobo' => 5_000_000,
            'currency' => 'NGN',
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);

        $approval = OwnershipApproval::create([
            'shareholder_application_id' => $application->id,
            'decision' => 'approved',
            'reason' => 'Approved department shareholder test record.',
            'decided_at' => now(),
        ]);
        OwnershipRecord::create([
            'shareholder_application_id' => $application->id,
            'ownership_approval_id' => $approval->id,
            'shareholder_profile_id' => $profile->id,
            'department_id' => $department->id,
            'shareholder_level_id' => $level->id,
            'contribution_amount_kobo' => 5_000_000,
            'currency' => 'NGN',
            'ownership_units' => '10.00000000',
            'status' => 'approved',
            'approved_at' => now(),
        ]);

        $this->actingAs($manager)
            ->get(route('departments.dashboard.shareholders', $department->slug))
            ->assertOk()
            ->assertSee('Private Department Shareholder')
            ->assertSee('WS-DEPARTMENT-LIST')
            ->assertSee('Department Test Level')
            ->assertSee('10.00000000 units')
            ->assertDontSee('WSA-OTHER-DEPARTMENT')
            ->assertDontSee('private.department@example.test')
            ->assertDontSee('Private address that must not appear.');

        $this->actingAs($manager)
            ->get(route('departments.dashboard.shareholders', $otherDepartment->slug))
            ->assertForbidden();
    }

    public function test_department_can_submit_a_historically_recorded_report_for_publication_review(): void
    {
        Storage::fake('private');
        $department = $this->department('Historical Reports');
        $manager = $this->financeManager($department);
        $department->financialEntries()->create([
            'recorded_by' => $manager->id,
            'entry_type' => 'income',
            'direction' => 'inflow',
            'amount_kobo' => 25_000,
            'currency' => 'NGN',
            'reference' => 'WSF-HISTORY-'.Str::upper(Str::random(8)),
            'description' => 'Approved department income for historical report test.',
            'status' => 'approved',
            'effective_at' => today(),
        ]);

        $this->actingAs($manager)
            ->post(route('departments.dashboard.reports.store', $department->slug), [
                'title' => 'December department report',
                'period' => 'monthly',
                'date' => today()->format('Y-m-d'),
            ])
            ->assertRedirect();

        $report = $department->reports()->firstOrFail();
        $this->assertSame('pending_review', $report->status);
        $this->assertSame('December department report', $report->title);
        $this->assertSame(today()->startOfMonth()->format('Y-m-d'), $report->period_start->format('Y-m-d'));
        Storage::disk('private')->assertExists($report->storage_path);
        $this->assertDatabaseHas('financial_report_status_histories', [
            'financial_report_publication_id' => $report->id,
            'to_status' => 'pending_review',
        ]);
    }

    public function test_reports_use_scoped_date_ranges_and_safe_csv_and_pdf_exports(): void
    {
        $department = $this->department('Reports');
        $manager = $this->financeManager($department);
        $entry = $department->financialEntries()->create([
            'recorded_by' => $manager->id,
            'entry_type' => 'income',
            'direction' => 'inflow',
            'amount_kobo' => 1_250,
            'currency' => 'NGN',
            'reference' => 'WSF-REPORT-'.Str::upper(Str::random(8)),
            'description' => '=SUM(1,1)',
            'status' => 'approved',
            'effective_at' => today(),
        ]);
        $entry->income()->create([
            'income_category' => 'Other income',
            'source_reference' => 'REPORT-REF-01',
        ]);

        $parameters = [
            'department' => $department->slug,
            'period' => 'custom',
            'from' => today()->format('Y-m-d'),
            'to' => today()->format('Y-m-d'),
        ];

        $this->actingAs($manager)
            ->get(route('departments.dashboard.reports', $parameters))
            ->assertOk()
            ->assertSee($entry->reference)
            ->assertSee('₦12.50');

        $csvResponse = $this->actingAs($manager)
            ->get(route('departments.dashboard.reports.csv', $parameters))
            ->assertDownload($department->slug.'-financial-report-'.today()->format('Ymd').'-'.today()->format('Ymd').'.csv');
        $this->assertStringContainsString("'=SUM(1,1)", $csvResponse->streamedContent());

        $this->actingAs($manager)
            ->get(route('departments.dashboard.reports.pdf', $parameters))
            ->assertDownload($department->slug.'-financial-report-'.today()->format('Ymd').'-'.today()->format('Ymd').'.pdf');
    }

    private function department(string $label): Department
    {
        return Department::create([
            'name' => $label.' Finance Department '.Str::upper(Str::random(6)),
            'slug' => Str::slug($label.'-finance-'.Str::random(10)),
            'description' => 'Department finance test record.',
            'status' => 'active',
            'is_published' => true,
        ]);
    }

    private function financeManager(Department $department): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $role = Role::query()
            ->where('name', 'department_finance_manager')
            ->where('scope', 'department')
            ->firstOrFail();

        DepartmentManagerAssignment::create([
            'department_id' => $department->id,
            'user_id' => $user->id,
            'role_id' => $role->id,
            'starts_at' => now()->subMinute(),
        ]);

        return $user;
    }

    private function companyAdministrator(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $role = Role::query()
            ->where('name', 'company_admin')
            ->where('scope', 'company')
            ->firstOrFail();
        $user->roles()->attach($role);

        return $user;
    }
}
