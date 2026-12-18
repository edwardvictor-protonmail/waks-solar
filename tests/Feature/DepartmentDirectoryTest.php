<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Department;
use App\Models\DepartmentOffering;
use App\Models\FinancialReportPublication;
use App\Models\Role;
use App\Models\ShareholderLevel;
use App\Models\User;
use Database\Seeders\DepartmentSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DepartmentDirectoryTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('private');
    }

    public function test_directory_reads_all_twenty_seeded_departments_from_mysql(): void
    {
        $this->seed(DepartmentSeeder::class);

        $response = $this->get(route('departments.index'))
            ->assertOk()
            ->assertSee('20 departments found');

        $this->assertSame(20, Department::count());
        foreach (Department::query()->get() as $department) {
            $response->assertSee($department->name)
                ->assertSee(route('departments.show', $department->slug), false);
        }
    }

    public function test_search_and_status_filters_return_only_matching_departments(): void
    {
        $this->seed(DepartmentSeeder::class);
        Department::where('slug', 'hotels')->update([
            'status' => 'suspended',
            'is_published' => true,
        ]);
        Department::where('slug', 'hospitals')->update(['status' => 'active']);

        $this->get(route('departments.index', ['q' => 'hotels', 'status' => 'suspended']))
            ->assertOk()
            ->assertSee('Hotels Department')
            ->assertDontSee('Hospitals Department')
            ->assertSee('1 department found');

        $this->get(route('departments.index', ['q' => 'not-a-department']))
            ->assertOk()
            ->assertSee('No departments match those filters');
    }

    public function test_every_seeded_department_has_its_own_database_backed_page(): void
    {
        $this->seed(DepartmentSeeder::class);

        foreach (Department::query()->orderBy('name')->get() as $department) {
            $this->get(route('departments.show', $department->slug))
                ->assertOk()
                ->assertSee($department->name)
                ->assertSee('Information awaiting publication');
        }
    }

    public function test_unpublished_information_and_funding_targets_are_not_public(): void
    {
        $department = Department::create([
            'name' => 'Private Draft Department',
            'slug' => 'private-draft-department',
            'description' => 'This unpublished description must remain hidden.',
            'status' => 'draft',
            'funding_target_kobo' => 500_000_000,
            'is_published' => false,
        ]);

        $this->get(route('departments.show', $department->slug))
            ->assertOk()
            ->assertSee('Official department information is awaiting publication.')
            ->assertSee('There is no eligible approved share offering for new applications.')
            ->assertSee('No published financial reports')
            ->assertSee('No published department announcements')
            ->assertSee('No published development updates')
            ->assertDontSee('This unpublished description must remain hidden.')
            ->assertDontSee('500,000,000');
    }

    public function test_published_page_shows_only_approved_public_records(): void
    {
        $department = Department::create([
            'name' => 'Published Department',
            'slug' => 'published-department',
            'description' => 'Official description supplied by the company.',
            'status' => 'active',
            'funding_target_kobo' => 500_000_025,
            'is_published' => true,
        ]);
        $level = ShareholderLevel::create([
            'code' => 'department-test-level',
            'name' => 'Approved test level',
            'amount_kobo' => 5_000_000,
            'currency' => 'NGN',
        ]);
        DepartmentOffering::create([
            'department_id' => $department->id,
            'shareholder_level_id' => $level->id,
            'version' => 1,
            'amount_kobo' => 5_000_000,
            'currency' => 'NGN',
            'status' => 'approved',
            'is_public' => true,
            'approved_at' => now(),
        ]);
        DepartmentOffering::create([
            'department_id' => $department->id,
            'shareholder_level_id' => $level->id,
            'version' => 2,
            'amount_kobo' => 6_000_000,
            'currency' => 'NGN',
            'status' => 'draft',
            'is_public' => false,
        ]);
        Announcement::create([
            'department_id' => $department->id,
            'title' => 'Approved department announcement',
            'body' => 'Official public development update.',
            'status' => 'published',
            'is_public' => true,
            'approved_at' => now(),
            'published_at' => now(),
        ]);
        Announcement::create([
            'department_id' => $department->id,
            'title' => 'Published construction milestone',
            'body' => 'A verified development milestone.',
            'category' => 'development_update',
            'status' => 'published',
            'is_public' => true,
            'approved_at' => now(),
            'published_at' => now(),
        ]);
        Announcement::create([
            'department_id' => $department->id,
            'title' => 'Unapproved private draft',
            'body' => 'This must not appear.',
            'status' => 'draft',
            'is_public' => false,
        ]);
        Storage::disk('private')->put('reports/annual-report.pdf', '%PDF-1.4 test report');
        $report = FinancialReportPublication::create([
            'department_id' => $department->id,
            'title' => 'Approved annual report',
            'period_start' => '2025-01-01',
            'period_end' => '2025-12-31',
            'storage_disk' => 'private',
            'storage_path' => 'reports/annual-report.pdf',
            'status' => 'published',
            'approved_at' => now(),
            'published_at' => now(),
        ]);
        FinancialReportPublication::create([
            'department_id' => $department->id,
            'title' => 'Unapproved report draft',
            'period_start' => '2025-01-01',
            'period_end' => '2025-12-31',
            'storage_disk' => 'private',
            'storage_path' => 'reports/private-draft.pdf',
            'status' => 'draft',
        ]);

        $this->get(route('departments.show', $department->slug))
            ->assertOk()
            ->assertSee('Official description supplied by the company.')
            ->assertSee('₦50,000.00')
            ->assertSee('₦5,000,000.25')
            ->assertSee('Approved annual report')
            ->assertSee('Approved department announcement')
            ->assertSee('Published construction milestone')
            ->assertDontSee('Unapproved private draft')
            ->assertDontSee('Unapproved report draft')
            ->assertDontSee('This must not appear.');

        $this->get(route('departments.reports.download', [
            'department' => $department->slug,
            'report' => $report,
        ]))->assertDownload('annual-report.pdf');
    }

    public function test_suspended_department_displays_that_new_applications_are_paused(): void
    {
        $department = Department::create([
            'name' => 'Suspended Department',
            'slug' => 'suspended-department',
            'description' => 'Published information for a suspended department.',
            'status' => 'suspended',
            'is_published' => true,
        ]);

        $this->get(route('departments.show', $department->slug))
            ->assertOk()
            ->assertSee('This department is suspended. New shareholder applications are not accepted.')
            ->assertDontSee('Apply now')
            ->assertDontSee('Start application');
    }

    public function test_company_administrator_can_create_a_future_department_and_publish_its_page(): void
    {
        $administrator = $this->companyAdministrator();

        $this->actingAs($administrator)
            ->post(route('admin.departments.store'), [
                'name' => 'Future Business Department',
                'slug' => 'future-business',
                'description' => 'Approved future business description.',
                'status' => 'active',
                'funding_target' => '5000000.25',
                'is_published' => '1',
            ])
            ->assertRedirect();

        $department = Department::where('slug', 'future-business')->firstOrFail();
        $this->assertSame(500_000_025, $department->funding_target_kobo);
        $this->assertTrue($department->is_published);

        $this->actingAs($administrator)
            ->get(route('admin.departments.edit', $department))
            ->assertOk()
            ->assertSee('Edit department');

        $this->actingAs($administrator)
            ->put(route('admin.departments.update', $department), [
                'name' => $department->name,
                'slug' => $department->slug,
                'description' => $department->description,
                'status' => 'suspended',
                'funding_target' => '5000000.25',
                'is_published' => '1',
                'reason' => 'Operations are paused pending an internal department review.',
            ])
            ->assertRedirect();

        $department->refresh();
        $this->assertSame('suspended', $department->status);

        $this->get(route('departments.show', $department->slug))
            ->assertOk()
            ->assertSee('Approved future business description.')
            ->assertSee('₦5,000,000.25');
    }

    public function test_department_administration_is_not_available_to_shareholders_or_guests(): void
    {
        $this->get(route('admin.departments.create'))
            ->assertRedirect(route('login'));

        $shareholder = User::factory()->create(['email_verified_at' => now()]);
        $this->actingAs($shareholder)
            ->get(route('admin.departments.create'))
            ->assertForbidden();
    }

    public function test_department_slug_and_name_must_be_unique(): void
    {
        Department::create([
            'name' => 'Existing Department',
            'slug' => 'existing-department',
            'description' => 'Existing description.',
        ]);
        $administrator = $this->companyAdministrator();

        $this->actingAs($administrator)
            ->from(route('admin.departments.create'))
            ->post(route('admin.departments.store'), [
                'name' => 'Existing Department',
                'slug' => 'existing-department',
                'description' => 'Duplicate department.',
                'status' => 'draft',
            ])
            ->assertRedirect(route('admin.departments.create'))
            ->assertSessionHasErrors(['name', 'slug']);
    }

    public function test_unpublished_report_cannot_be_downloaded(): void
    {
        $department = Department::create([
            'name' => 'Reports Department',
            'slug' => 'reports-department',
            'description' => 'Published report page.',
            'status' => 'active',
            'is_published' => true,
        ]);
        $report = FinancialReportPublication::create([
            'department_id' => $department->id,
            'title' => 'Draft report',
            'period_start' => '2025-01-01',
            'period_end' => '2025-12-31',
            'storage_disk' => 'private',
            'storage_path' => 'reports/draft.pdf',
            'status' => 'draft',
        ]);

        $this->get(route('departments.reports.download', [
            'department' => $department->slug,
            'report' => $report,
        ]))->assertNotFound();
    }

    private function companyAdministrator(): User
    {
        $administrator = User::factory()->create(['email_verified_at' => now()]);
        $role = Role::firstOrCreate(
            ['name' => 'company_admin', 'scope' => 'company'],
            ['description' => 'Company-wide administration role.'],
        );
        $administrator->roles()->attach($role);

        return $administrator;
    }
}
