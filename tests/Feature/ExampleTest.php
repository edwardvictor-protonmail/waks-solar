<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Announcement;
use Database\Seeders\DepartmentSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_the_health_endpoint_reports_application_status(): void
    {
        $response = $this->get('/health');

        $response
            ->assertOk()
            ->assertJson([
                'status' => 'ok',
                'timezone' => 'Africa/Lagos',
            ]);
    }

    public function test_public_pages_are_available(): void
    {
        $this->seed(DepartmentSeeder::class);

        foreach ([
            '/',
            '/departments',
            '/departments/hotels',
            '/how-shareholding-works',
            '/transparency',
            '/announcements',
            '/about',
            '/contact',
            '/privacy',
            '/terms',
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_registration_and_login_pages_offer_functional_forms(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('Create your account')
            ->assertSee('name="profile_photo"', false);

        $this->get('/login')
            ->assertOk()
            ->assertSee('Email or phone number')
            ->assertSee('name="identifier"', false);
    }

    public function test_public_pages_keep_ownership_disclosure_without_repetitive_photo_captions(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertDontSee('Illustrative stock photography')
            ->assertDontSee('An application or payment alone does not establish legal ownership.')
            ->assertSee('Payment reconciliation and ownership approval remain separate decisions.');

        $this->get('/departments')
            ->assertOk()
            ->assertDontSee('not a company asset')
            ->assertDontSee('official records only');

        $this->get('/login')
            ->assertOk()
            ->assertDontSee('Illustrative stock photography');

        $this->get('/how-shareholding-works')
            ->assertOk()
            ->assertSee('Registration, application submission or payment does not by itself prove ownership.');
    }

    public function test_homepage_uses_active_department_count_and_approved_announcements(): void
    {
        Department::create([
            'name' => 'Active Public Department',
            'slug' => 'active-public-department',
            'description' => 'Approved public department description.',
            'status' => 'active',
            'is_published' => true,
        ]);
        Department::create([
            'name' => 'Draft Public Department',
            'slug' => 'draft-public-department',
            'description' => 'Unpublished department description.',
            'status' => 'draft',
            'is_published' => false,
        ]);
        Announcement::create([
            'title' => 'Approved homepage announcement',
            'body' => 'This notice has been officially published.',
            'category' => 'announcement',
            'status' => 'published',
            'is_public' => true,
            'approved_at' => now(),
            'published_at' => now(),
        ]);
        Announcement::create([
            'title' => 'Draft homepage announcement',
            'body' => 'This notice must not be shown.',
            'category' => 'announcement',
            'status' => 'draft',
            'is_public' => false,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('1')
            ->assertSee('Active department')
            ->assertSee('Active Public Department')
            ->assertDontSee('Draft Public Department')
            ->assertSee('Approved homepage announcement')
            ->assertDontSee('Draft homepage announcement');
    }

    public function test_department_directory_contains_all_initial_departments(): void
    {
        $this->seed(DepartmentSeeder::class);
        $departments = Department::query()->orderBy('name')->pluck('name');

        $response = $this->get('/departments');

        $response->assertOk()->assertSee('20 departments found');
        foreach ($departments as $department) {
            $response->assertSee($department);
        }
    }
}
