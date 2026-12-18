<?php

namespace Tests\Feature;

use App\Contracts\SmsProvider;
use App\Models\Announcement;
use App\Models\Department;
use App\Models\Role;
use App\Models\ShareholderApplication;
use App\Models\ShareholderLevel;
use App\Models\SupportAttachment;
use App\Models\SupportTicket;
use App\Models\User;
use App\Notifications\ShareholderInAppNotification;
use App\Services\ScheduledAnnouncementPublisher;
use App\Services\ShareholderNotificationDelivery;
use Carbon\Carbon;
use Database\Seeders\RoleSeeder;
use Database\Seeders\ShareholderLevelSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class CommunicationsAndSupportTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        config(['auth.email_verification_required' => true]);
        $this->seed(RoleSeeder::class);
        $this->seed(ShareholderLevelSeeder::class);
    }

    public function test_department_announcements_notify_only_shareholders_with_activity_in_that_department(): void
    {
        $administrator = $this->administrator();
        $department = $this->department('Solar Operations');
        $recipient = $this->shareholder('notice-recipient@example.test');
        $unrelated = $this->shareholder('notice-unrelated@example.test');
        $this->application($recipient, $department);
        $announcement = $this->announcement($administrator, $department);
        $updatedTitle = 'Updated approved department notice '.Str::upper(Str::random(5));

        $this->actingAs($administrator)
            ->put(route('admin.announcements.update', $announcement), [
                'department_id' => $department->id,
                'title' => $updatedTitle,
                'body' => 'This updated official notice contains approved department information.',
                'category' => 'development_update',
            ])
            ->assertRedirect(route('admin.announcements.index'));
        $this->assertSame($updatedTitle, $announcement->fresh()->title);

        $this->actingAs($administrator)
            ->post(route('admin.announcements.publish', $announcement), [
                'reason' => 'This official notice has been reviewed and approved.',
            ])
            ->assertRedirect(route('admin.announcements.index'));

        $this->assertDatabaseHas('notifications', [
            'notifiable_type' => User::class,
            'notifiable_id' => $recipient->id,
        ]);
        $this->assertDatabaseMissing('notifications', [
            'notifiable_type' => User::class,
            'notifiable_id' => $unrelated->id,
        ]);

        $notification = DB::table('notifications')
            ->where('notifiable_id', $recipient->id)
            ->first();
        $this->actingAs($recipient)
            ->post(route('shareholder.dashboard.notifications.read', $notification->id))
            ->assertRedirect(route('announcements').'#announcement-'.$announcement->id);

        $this->actingAs($administrator)
            ->post(route('admin.announcements.archive', $announcement), [
                'reason' => 'The notice is no longer current and should be archived.',
            ])
            ->assertRedirect(route('admin.announcements.index'));

        $this->assertSame('archived', $announcement->fresh()->status);
        $this->get(route('announcements'))->assertDontSee($announcement->title);
    }

    public function test_scheduled_announcement_is_not_public_until_scheduler_publishes_it(): void
    {
        $administrator = $this->administrator();
        $department = $this->department('Scheduled Updates');
        $recipient = $this->shareholder('scheduled-recipient@example.test');
        $this->application($recipient, $department);
        $announcement = $this->announcement($administrator, $department);
        $scheduledFor = now()->addHour();

        $this->actingAs($administrator)
            ->post(route('admin.announcements.publish', $announcement), [
                'reason' => 'This notice is approved for the selected future publication date.',
                'publish_at' => $scheduledFor->format('Y-m-d\TH:i'),
            ])
            ->assertRedirect(route('admin.announcements.index'));

        $this->assertSame('scheduled', $announcement->fresh()->status);
        $this->assertDatabaseMissing('notifications', ['notifiable_id' => $recipient->id]);
        $this->get(route('announcements'))->assertDontSee($announcement->title);

        Carbon::setTestNow($scheduledFor->copy()->addMinute());
        try {
            $this->assertSame(1, app(ScheduledAnnouncementPublisher::class)->publishDue());
            $this->get(route('announcements'))->assertSee($announcement->title);
        } finally {
            Carbon::setTestNow();
        }

        $this->assertSame('published', $announcement->fresh()->status);
        $this->assertNotNull($announcement->fresh()->notifications_sent_at);
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $recipient->id]);
    }

    public function test_support_tickets_attachments_and_messages_are_private_and_internal_notes_stay_hidden(): void
    {
        Storage::fake('private');
        $shareholder = $this->shareholder('support-owner@example.test');
        $otherShareholder = $this->shareholder('support-other@example.test');
        $administrator = $this->administrator();

        $this->actingAs($shareholder)
            ->post(route('support.tickets.store'), [
                'subject' => 'Question about my application',
                'category' => 'application',
                'message' => 'Please help me understand the latest application status.',
                'attachments' => [UploadedFile::fake()->createWithContent('application.pdf', '%PDF-1.4 test document')],
            ])
            ->assertRedirect();

        $ticket = SupportTicket::query()->where('user_id', $shareholder->id)->firstOrFail();
        $attachment = SupportAttachment::query()->firstOrFail();
        Storage::disk('private')->assertExists($attachment->storage_path);

        $this->actingAs($shareholder)
            ->get(route('support.tickets.show', $ticket->reference))
            ->assertOk()
            ->assertSee($ticket->subject)
            ->assertSee('application.pdf');
        $this->actingAs($otherShareholder)
            ->get(route('support.tickets.show', $ticket->reference))
            ->assertNotFound();
        $this->actingAs($otherShareholder)
            ->get(route('support.attachments.download', $attachment))
            ->assertNotFound();
        $this->actingAs($shareholder)
            ->get(route('support.attachments.download', $attachment))
            ->assertOk();
        $this->actingAs($administrator)
            ->get(route('support.attachments.download', $attachment))
            ->assertOk();
        $this->actingAs($shareholder)
            ->post(route('support.tickets.reply', $ticket->reference), [
                'message' => 'Here is another detail to help resolve the issue.',
            ])
            ->assertRedirect(route('support.tickets.show', $ticket->reference));

        $this->actingAs($administrator)
            ->put(route('admin.support-tickets.update', $ticket), [
                'status' => 'in_progress',
                'priority' => 'high',
                'assigned_to' => $administrator->id,
                'reason' => 'Assigned for review and a response is being prepared.',
                'message' => 'We are reviewing your request and will follow up here.',
            ])
            ->assertRedirect(route('admin.support-tickets.index'));
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $shareholder->id,
            'type' => ShareholderInAppNotification::class,
        ]);

        $this->actingAs($administrator)
            ->put(route('admin.support-tickets.update', $ticket), [
                'status' => 'in_progress',
                'priority' => 'high',
                'assigned_to' => $administrator->id,
                'reason' => 'An internal investigation note is recorded for staff.',
                'message' => 'Internal note: check the application record.',
                'is_internal' => '1',
                'attachments' => [UploadedFile::fake()->createWithContent('staff-only.pdf', '%PDF-1.4 internal')],
            ])
            ->assertRedirect(route('admin.support-tickets.index'));

        $internalAttachment = SupportAttachment::query()
            ->whereHas('message', fn ($query) => $query->where('is_internal', true))
            ->firstOrFail();
        $this->actingAs($shareholder)
            ->get(route('support.tickets.show', $ticket->reference))
            ->assertOk()
            ->assertSee('Here is another detail')
            ->assertSee('We are reviewing your request')
            ->assertDontSee('Internal note: check the application record.');
        $this->actingAs($shareholder)
            ->get(route('support.attachments.download', $internalAttachment))
            ->assertNotFound();
        $this->actingAs($administrator)
            ->get(route('admin.support-tickets.index'))
            ->assertOk()
            ->assertSee('Internal note: check the application record.');
        $this->assertDatabaseHas('support_ticket_status_histories', [
            'support_ticket_id' => $ticket->id,
            'to_status' => 'in_progress',
        ]);
    }

    public function test_unconfigured_mail_is_not_reported_as_sent_and_sms_fake_is_explicitly_simulated(): void
    {
        Queue::fake();
        $shareholder = $this->shareholder('delivery@example.test');
        config(['communications.email_enabled' => false]);

        app(ShareholderNotificationDelivery::class)->notify(
            $shareholder,
            'Account update',
            'There is a new account update.',
            ['type' => 'profile'],
        );

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $shareholder->id,
            'type' => ShareholderInAppNotification::class,
        ]);
        Queue::assertNothingPushed();

        config([
            'communications.email_enabled' => true,
            'mail.default' => 'smtp',
            'mail.mailers.smtp.transport' => 'smtp',
            'mail.mailers.smtp.host' => 'smtp.waks-solar.test',
            'mail.from.address' => 'notifications@waks-solar.test',
        ]);
        app(ShareholderNotificationDelivery::class)->notify(
            $shareholder,
            'Account update',
            'There is a new account update.',
            ['type' => 'profile'],
        );
        Queue::assertPushed(SendQueuedNotifications::class);

        $result = app(SmsProvider::class)->send('+2348012345678', 'Test message');
        $this->assertSame('simulated', $result->status);
        $this->assertTrue($result->simulated);
    }

    public function test_verification_request_reports_unconfigured_mail_without_claiming_delivery(): void
    {
        $shareholder = $this->shareholder('verification-unconfigured@example.test');
        $shareholder->forceFill(['email_verified_at' => null])->save();
        config(['communications.email_enabled' => false]);
        Notification::fake();

        $this->actingAs($shareholder)
            ->post(route('verification.send'))
            ->assertRedirect()
            ->assertSessionHas('status', 'verification-email-unavailable');

        Notification::assertNothingSent();
    }

    private function administrator(): User
    {
        $administrator = User::factory()->create(['email_verified_at' => now()]);
        $role = Role::query()->where('name', 'company_admin')->where('scope', 'company')->firstOrFail();
        $administrator->roles()->attach($role, ['assigned_at' => now()]);

        return $administrator;
    }

    private function shareholder(string $email): User
    {
        $user = User::factory()->create(['email' => $email, 'email_verified_at' => now()]);
        $user->shareholderProfile()->create([
            'shareholder_number' => 'WS-'.Str::upper(Str::random(16)),
            'status' => 'verified',
        ]);

        return $user;
    }

    private function department(string $name): Department
    {
        $slug = Str::slug($name.'-'.Str::random(8));

        return Department::create([
            'name' => $name.' '.Str::upper(Str::random(5)),
            'slug' => $slug,
            'description' => 'Department for communication workflow tests.',
            'status' => 'active',
            'is_published' => true,
        ]);
    }

    private function application(User $user, Department $department): ShareholderApplication
    {
        $profile = $user->shareholderProfile;
        $level = ShareholderLevel::query()->where('code', 'small')->firstOrFail();

        return ShareholderApplication::create([
            'reference' => 'WSA-'.Str::upper((string) Str::ulid()),
            'shareholder_profile_id' => $profile->id,
            'applicant_name_snapshot' => $user->name,
            'shareholder_number_snapshot' => $profile->shareholder_number,
            'department_id' => $department->id,
            'shareholder_level_id' => $level->id,
            'amount_kobo' => $level->amount_kobo,
            'currency' => $level->currency,
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);
    }

    private function announcement(User $administrator, Department $department): Announcement
    {
        return Announcement::create([
            'department_id' => $department->id,
            'created_by' => $administrator->id,
            'title' => 'Approved department update '.Str::upper(Str::random(5)),
            'body' => 'This is a company-approved update for the selected department.',
            'category' => 'announcement',
            'status' => 'draft',
            'is_public' => false,
        ]);
    }
}
