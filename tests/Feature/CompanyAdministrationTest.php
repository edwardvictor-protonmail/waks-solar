<?php

namespace Tests\Feature;

use App\Models\AllocationRule;
use App\Models\AllocationRuleApproval;
use App\Models\Announcement;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\DepartmentManagerAssignment;
use App\Models\DepartmentOffering;
use App\Models\FinancialReportPublication;
use App\Models\Role;
use App\Models\ShareholderApplication;
use App\Models\ShareholderLevel;
use App\Models\SupportTicket;
use App\Models\TermsVersion;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Database\Seeders\ShareholderLevelSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use LogicException;
use Tests\TestCase;

class CompanyAdministrationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->seed(ShareholderLevelSeeder::class);
    }

    public function test_admin_dashboard_uses_database_metrics_and_denies_non_administrators(): void
    {
        $administrator = $this->administrator();
        $profileUser = User::factory()->create();
        $profile = $profileUser->shareholderProfile()->create([
            'shareholder_number' => 'WS-'.Str::upper(Str::random(12)),
            'status' => 'pending',
        ]);
        $department = $this->department('Metric', 'active');
        $level = ShareholderLevel::query()->firstOrCreate(
            ['code' => 'admin-test-level'],
            ['name' => 'Administration Test Level', 'amount_kobo' => 100_000, 'currency' => 'NGN'],
        );
        ShareholderApplication::create([
            'reference' => 'WSA-'.Str::upper((string) Str::ulid()),
            'shareholder_profile_id' => $profile->id,
            'applicant_name_snapshot' => $profileUser->name,
            'shareholder_number_snapshot' => $profile->shareholder_number,
            'department_id' => $department->id,
            'shareholder_level_id' => $level->id,
            'amount_kobo' => 100_000,
            'currency' => 'NGN',
            'status' => 'ownership_pending',
            'submitted_at' => now(),
        ]);
        SupportTicket::create([
            'reference' => 'WST-'.Str::upper(Str::random(12)),
            'user_id' => $profileUser->id,
            'subject' => 'Pending complaint',
            'status' => 'open',
            'priority' => 'normal',
        ]);
        FinancialReportPublication::create([
            'department_id' => $department->id,
            'title' => 'Awaiting publication report',
            'period_start' => today()->startOfMonth(),
            'period_end' => today(),
            'storage_disk' => 'private',
            'storage_path' => 'reports/pending.pdf',
            'status' => 'draft',
        ]);

        $this->actingAs($administrator)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('metrics', fn (array $metrics): bool => $metrics['shareholders'] === 1
                && $metrics['activeDepartments'] === 1
                && $metrics['ownershipApprovals'] === 1
                && $metrics['pendingComplaints'] === 1
                && $metrics['reportsAwaitingPublication'] === 1)
            ->assertSee('Administration overview')
            ->assertSee('Pending complaints');

        $shareholder = User::factory()->create();
        $this->actingAs($shareholder)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_shareholder_export_is_permissioned_audited_and_excludes_identity_documents(): void
    {
        $administrator = $this->administrator();
        $shareholderUser = User::factory()->create([
            'email_verified_at' => now(),
            'email' => 'export@example.test',
        ]);
        $profile = $shareholderUser->shareholderProfile()->create([
            'shareholder_number' => 'WS-EXPORT-001',
            'phone_number' => '+2348099988776',
            'residential_address' => 'Private address must not be exported.',
            'status' => 'verified',
        ]);

        $response = $this->actingAs($administrator)
            ->get(route('admin.shareholders.export', ['status' => 'verified']))
            ->assertOk();
        $this->assertStringContainsString(
            'waks-solar-shareholders-',
            (string) $response->headers->get('Content-Disposition'),
        );

        $csv = $response->streamedContent();
        $this->assertStringContainsString('Shareholder ID', $csv);
        $this->assertStringContainsString('WS-EXPORT-001', $csv);
        $this->assertStringContainsString('export@example.test', $csv);
        $this->assertStringNotContainsString('Private address', $csv);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'administrator.shareholder_export',
            'actor_id' => $administrator->id,
        ]);

        $pdfResponse = $this->actingAs($administrator)
            ->get(route('admin.shareholders.export.pdf', ['status' => 'verified']))
            ->assertOk();
        $this->assertStringStartsWith('%PDF-', $pdfResponse->getContent());
        $this->assertStringContainsString(
            '.pdf',
            (string) $pdfResponse->headers->get('Content-Disposition'),
        );
        $pdfAudit = AuditLog::query()
            ->where('event', 'administrator.shareholder_export')
            ->where('actor_id', $administrator->id)
            ->orderByDesc('id')
            ->firstOrFail();
        $this->assertSame('pdf', $pdfAudit->metadata['format']);

        $shareholderUser = User::factory()->create(['email_verified_at' => now()]);
        $this->actingAs($shareholderUser)
            ->get(route('admin.shareholders.export'))
            ->assertForbidden();
        $this->get(route('admin.shareholders.export.pdf'))
            ->assertForbidden();
    }

    public function test_shareholder_account_restriction_is_audited_and_blocks_existing_sessions(): void
    {
        $administrator = $this->administrator();
        $shareholderUser = User::factory()->create(['email_verified_at' => now()]);
        $profile = $shareholderUser->shareholderProfile()->create([
            'shareholder_number' => 'WS-'.Str::upper(Str::random(12)),
            'status' => 'verified',
        ]);

        $this->actingAs($administrator)
            ->post(route('admin.shareholders.status', $profile), [
                'action' => 'suspend',
                'reason' => 'Documented suspicious activity requiring account review.',
            ])
            ->assertRedirect(route('admin.shareholders.show', $profile));

        $this->assertSame('suspended', $profile->refresh()->status);
        $this->assertDatabaseHas('shareholder_account_status_histories', [
            'shareholder_profile_id' => $profile->id,
            'from_status' => 'verified',
            'to_status' => 'suspended',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'shareholder.account.suspended',
            'auditable_id' => $profile->id,
        ]);

        $this->actingAs($shareholderUser)
            ->get(route('shareholder.dashboard'))
            ->assertRedirect(route('login'));
        $this->assertGuest();

        $this->actingAs($administrator)
            ->post(route('admin.shareholders.status', $profile), [
                'action' => 'restore',
                'reason' => 'Security review completed and access is approved.',
            ])
            ->assertRedirect();
        $this->assertSame('verified', $profile->refresh()->status);
    }

    public function test_share_level_changes_are_exact_and_historically_audited(): void
    {
        $administrator = $this->administrator();
        $level = ShareholderLevel::query()->where('code', 'small')->firstOrFail();
        $oldAmount = $level->amount_kobo;

        $this->actingAs($administrator)
            ->put(route('admin.share-levels.update', $level), [
                'amount' => '50000.25',
                'is_enabled' => '1',
                'reason' => 'Company-approved adjustment to central level pricing.',
            ])
            ->assertRedirect(route('admin.share-levels.index'));

        $this->assertSame(5_000_025, $level->refresh()->amount_kobo);
        $this->assertTrue($level->is_enabled);
        $this->assertDatabaseHas('shareholder_level_change_histories', [
            'shareholder_level_id' => $level->id,
            'from_amount_kobo' => $oldAmount,
            'to_amount_kobo' => 5_000_025,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'shareholder_level.updated',
            'auditable_id' => $level->id,
        ]);
    }

    public function test_announcements_are_published_with_audit_and_appear_on_public_page(): void
    {
        $administrator = $this->administrator();
        $this->actingAs($administrator)
            ->post(route('admin.announcements.store'), [
                'title' => 'Official company notice for shareholders',
                'body' => 'This official notice contains a verified operational update.',
                'category' => 'announcement',
            ])
            ->assertRedirect(route('admin.announcements.index'));

        $announcement = Announcement::query()->firstOrFail();
        $this->assertSame('draft', $announcement->status);

        $this->actingAs($administrator)
            ->post(route('admin.announcements.publish', $announcement), [
                'reason' => 'Content checked and approved for public communication.',
            ])
            ->assertRedirect(route('admin.announcements.index'));

        $this->assertSame('published', $announcement->refresh()->status);
        $this->get(route('announcements'))
            ->assertOk()
            ->assertSee($announcement->title)
            ->assertSee($announcement->body);

        $this->actingAs($administrator)
            ->post(route('admin.announcements.unpublish', $announcement), [
                'reason' => 'Notice withdrawn pending a revised publication.',
            ])
            ->assertRedirect();
        $this->get(route('announcements'))->assertDontSee($announcement->title);
    }

    public function test_complaint_assignments_and_report_publication_keep_history(): void
    {
        Storage::fake('private');
        $administrator = $this->administrator();
        $assignee = $this->administrator();
        $department = $this->department('Operations', 'active');
        $ticket = SupportTicket::create([
            'reference' => 'WST-'.Str::upper(Str::random(12)),
            'subject' => 'Test support case',
            'status' => 'open',
            'priority' => 'normal',
        ]);

        $this->actingAs($administrator)
            ->put(route('admin.support-tickets.update', $ticket), [
                'status' => 'in_progress',
                'priority' => 'high',
                'assigned_to' => $assignee->id,
                'reason' => 'Assigned to an administrator for active investigation.',
            ])
            ->assertRedirect(route('admin.support-tickets.index'));
        $this->assertSame($assignee->id, $ticket->refresh()->assigned_to);
        $this->assertDatabaseHas('support_ticket_status_histories', [
            'support_ticket_id' => $ticket->id,
            'from_status' => 'open',
            'to_status' => 'in_progress',
        ]);

        $reportPath = 'reports/admin-review.pdf';
        Storage::disk('private')->put($reportPath, '%PDF-1.4 test');
        $report = FinancialReportPublication::create([
            'department_id' => $department->id,
            'title' => 'Department financial report',
            'period_start' => today()->startOfMonth(),
            'period_end' => today(),
            'storage_disk' => 'private',
            'storage_path' => $reportPath,
            'status' => 'draft',
        ]);
        $this->actingAs($administrator)
            ->post(route('admin.financial-reports.publish', $report), [
                'reason' => 'Report document checked against the approved ledger for publication.',
            ])
            ->assertRedirect(route('admin.financial-reports.index'));

        $this->assertSame('published', $report->refresh()->status);
        $this->assertDatabaseHas('financial_report_status_histories', [
            'financial_report_publication_id' => $report->id,
            'from_status' => 'draft',
            'to_status' => 'published',
        ]);

        $this->actingAs($administrator)
            ->post(route('admin.financial-reports.unpublish', $report), [
                'reason' => 'Report withdrawn while a revised disclosure is prepared.',
            ])
            ->assertRedirect(route('admin.financial-reports.index'));
        $this->assertSame('withdrawn', $report->refresh()->status);
        $this->assertDatabaseHas('financial_report_status_histories', [
            'financial_report_publication_id' => $report->id,
            'from_status' => 'published',
            'to_status' => 'withdrawn',
        ]);
        $this->get(route('departments.reports.download', [
            'department' => $department->slug,
            'report' => $report,
        ]))->assertNotFound();
    }

    public function test_audit_entries_cannot_be_updated_or_deleted_through_the_model(): void
    {
        $administrator = $this->administrator();
        $log = AuditLog::create([
            'actor_id' => $administrator->id,
            'event' => 'test.append_only',
            'auditable_type' => User::class,
            'auditable_id' => $administrator->id,
            'metadata' => ['test' => true],
            'occurred_at' => now(),
        ]);

        $this->expectException(LogicException::class);
        $log->update(['event' => 'test.changed']);
    }

    public function test_audit_entries_cannot_be_deleted_through_the_model(): void
    {
        $administrator = $this->administrator();
        $log = AuditLog::create([
            'actor_id' => $administrator->id,
            'event' => 'test.append_only_delete',
            'auditable_type' => User::class,
            'auditable_id' => $administrator->id,
            'occurred_at' => now(),
        ]);

        try {
            $log->delete();
            $this->fail('Audit log deletion should be rejected.');
        } catch (LogicException) {
            $this->assertDatabaseHas('audit_logs', ['id' => $log->id]);
        }
    }

    public function test_department_managers_cannot_open_company_administration(): void
    {
        $department = $this->department('Manager Access', 'active');
        $manager = User::factory()->create(['email_verified_at' => now()]);
        $role = Role::query()->where('name', 'department_finance_manager')->where('scope', 'department')->firstOrFail();
        DepartmentManagerAssignment::create([
            'department_id' => $department->id,
            'user_id' => $manager->id,
            'role_id' => $role->id,
            'starts_at' => now()->subMinute(),
        ]);

        $this->actingAs($manager)
            ->get(route('admin.dashboard'))
            ->assertForbidden();

        $this->actingAs($manager)
            ->get(route('admin.shareholders.index'))
            ->assertForbidden();
    }

    public function test_company_administrator_can_assign_and_revoke_department_manager_access(): void
    {
        $administrator = $this->administrator();
        $department = $this->department('Assignment', 'active');
        $manager = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($administrator)
            ->post(route('admin.departments.managers.store', $department), [
                'email' => $manager->email,
                'reason' => 'Assigning this verified manager to the named department.',
            ])
            ->assertRedirect(route('admin.departments.managers.index', $department));

        $assignment = $department->managerAssignments()->firstOrFail();
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'department.manager.assigned',
            'auditable_id' => $assignment->id,
        ]);
        $this->actingAs($manager)
            ->get(route('departments.dashboard', $department->slug))
            ->assertOk();

        $this->actingAs($administrator)
            ->delete(route('admin.departments.managers.revoke', [$department, $assignment]), [
                'reason' => 'Ending access after the department manager assignment period.',
            ])
            ->assertRedirect();
        $this->actingAs($manager)
            ->get(route('departments.dashboard', $department->slug))
            ->assertForbidden();
    }

    public function test_department_archive_requires_reason_and_hides_public_page_without_deleting_history(): void
    {
        $administrator = $this->administrator();
        $department = $this->department('Archive', 'active');
        $this->actingAs($administrator)
            ->post(route('admin.departments.archive', $department), [
                'reason' => 'Operations closed and department information is withdrawn.',
            ])
            ->assertRedirect(route('admin.departments.index'));

        $this->assertSame('archived', $department->refresh()->status);
        $this->assertFalse($department->is_published);
        $this->assertNotNull($department->archived_at);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'department.archived',
            'auditable_id' => $department->id,
        ]);
        $this->get(route('departments.show', $department->slug))->assertNotFound();
        $this->assertDatabaseHas('departments', ['id' => $department->id]);
    }

    public function test_successful_company_administrator_login_is_audited(): void
    {
        $administrator = $this->administrator();
        $this->post(route('login'), [
            'identifier' => $administrator->email,
            'password' => 'password',
        ])->assertRedirect();

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $administrator->id,
            'event' => 'administrator.login',
            'auditable_type' => User::class,
            'auditable_id' => $administrator->id,
        ]);
    }

    public function test_administrator_can_upload_and_publish_a_department_image(): void
    {
        Storage::fake('public');
        $administrator = $this->administrator();
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC');
        $image = UploadedFile::fake()->createWithContent('department.png', $png);

        $this->actingAs($administrator)
            ->post(route('admin.departments.store'), [
                'name' => 'Image Department '.Str::upper(Str::random(6)),
                'slug' => 'image-'.Str::lower(Str::random(8)),
                'description' => 'An officially approved department description.',
                'status' => 'active',
                'is_published' => '1',
                'image' => $image,
            ])
            ->assertRedirect();

        $department = Department::query()->where('slug', 'like', 'image-%')->latest('id')->firstOrFail();
        $this->assertNotNull($department->image_path);
        Storage::disk('public')->assertExists($department->image_path);
        $this->get(route('departments.show', $department->slug))
            ->assertOk()
            ->assertSee(Storage::disk('public')->url($department->image_path), false);
    }

    public function test_department_offering_can_be_withdrawn_without_deleting_its_snapshot(): void
    {
        $administrator = $this->administrator();
        $department = $this->department('Offering', 'active');
        $level = ShareholderLevel::query()->where('code', 'small')->firstOrFail();
        $level->update(['is_enabled' => true]);
        $termsContent = 'Approved terms for a department-specific test offering.';
        $terms = TermsVersion::create([
            'terms_type' => 'shareholder_application',
            'version' => 'admin-'.Str::lower(Str::random(8)),
            'content' => $termsContent,
            'content_sha256' => hash('sha256', $termsContent),
            'status' => 'approved',
            'approved_by' => $administrator->id,
            'approved_at' => now(),
            'effective_at' => now()->subMinute(),
        ]);
        $rule = AllocationRule::create([
            'department_id' => $department->id,
            'version' => 1,
            'name' => 'Company-supplied test allocation rule',
            'status' => 'approved',
            'created_by' => $administrator->id,
            'effective_at' => now()->subMinute(),
        ]);
        AllocationRuleApproval::create([
            'allocation_rule_id' => $rule->id,
            'reviewed_by' => $administrator->id,
            'decision' => 'approved',
            'reason' => 'Approved test rule.',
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
            'approved_by' => $administrator->id,
            'approved_at' => now(),
        ]);

        $this->actingAs($administrator)
            ->post(route('admin.department-offerings.suspend', $offering), [
                'reason' => 'The department offer is withdrawn pending updated approval.',
            ])
            ->assertRedirect(route('admin.department-offerings.index'));

        $this->assertSame('suspended', $offering->refresh()->status);
        $this->assertFalse($offering->is_public);
        $this->assertDatabaseHas('department_offering_status_histories', [
            'department_offering_id' => $offering->id,
            'from_status' => 'approved',
            'to_status' => 'suspended',
        ]);
        $this->get(route('departments.show', $department->slug))
            ->assertOk()
            ->assertDontSee('Select this level');
        $this->assertDatabaseHas('department_offerings', ['id' => $offering->id]);
    }

    private function administrator(): User
    {
        $administrator = User::factory()->create(['email_verified_at' => now()]);
        $role = Role::query()->where('name', 'company_admin')->where('scope', 'company')->firstOrFail();
        $administrator->roles()->attach($role, ['assigned_at' => now()]);

        return $administrator;
    }

    private function department(string $label, string $status): Department
    {
        return Department::create([
            'name' => $label.' Admin Department '.Str::upper(Str::random(6)),
            'slug' => Str::slug($label.'-admin-'.Str::random(10)),
            'description' => 'Administration test department.',
            'status' => $status,
            'is_published' => $status === 'active',
        ]);
    }
}
