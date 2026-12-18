<?php

namespace Tests\Feature;

use App\Models\IdentityDocument;
use App\Models\IdentityVerification;
use App\Models\Role;
use App\Models\ShareholderProfile;
use App\Models\User;
use App\Services\PhoneOtp\PhoneOtpService;
use App\Services\FaceVerification\FaceVerificationService;
use App\Notifications\ShareholderInAppNotification;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AuthenticationAndOnboardingTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        config(['auth.email_verification_required' => true]);
        Storage::fake('private');
    }

    public function test_registration_creates_a_private_profile_and_hashes_password_and_pin(): void
    {
        Notification::fake();
        $this->configureMailProvider();

        $this->post(route('register'), $this->registrationData())
            ->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'shareholder@example.test')->firstOrFail();
        $profile = $user->shareholderProfile;

        $this->assertAuthenticatedAs($user);
        $this->assertFalse($user->hasVerifiedEmail());
        $this->assertSame('+2348012345678', $profile->phone_number);
        $this->assertStringStartsWith('WS-', $profile->shareholder_number);
        $this->assertNotSame('SolarSecurePassword9', $user->password);
        $this->assertTrue(Hash::check('SolarSecurePassword9', $user->password));
        $this->assertTrue(Hash::check('123456', $profile->transaction_pin_hash));
        $this->assertArrayNotHasKey('transaction_pin_hash', $profile->toArray());
        Storage::disk('private')->assertExists($profile->profile_photo_path);
        Notification::assertSentTo($user, VerifyEmail::class);
        Notification::assertSentTo($user, ShareholderInAppNotification::class);
    }

    public function test_preview_can_disable_email_verification_without_disabling_private_routes(): void
    {
        config(['auth.email_verification_required' => false]);

        $this->post(route('register'), $this->registrationData())
            ->assertRedirect(route('profile.show'));

        $user = User::where('email', 'shareholder@example.test')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->hasVerifiedEmail());

        $this->get(route('shareholder.dashboard'))->assertOk();
        $this->get(route('profile.show'))->assertOk()->assertSee('Disabled for preview');
    }

    public function test_registration_validation_rejects_duplicate_email_and_phone(): void
    {
        $this->post(route('register'), $this->registrationData())->assertRedirect();
        $this->post(route('logout'));
        $this->post(route('register'), $this->registrationData([
            'email' => 'different@example.test',
        ]))->assertSessionHasErrors('phone_number');
        $this->post(route('register'), $this->registrationData([
            'email' => 'shareholder@example.test',
            'phone_number' => '+2348099988776',
        ]))->assertSessionHasErrors('email');

        $this->assertSame(1, User::count());
    }

    public function test_each_registered_shareholder_receives_a_distinct_identifier(): void
    {
        Notification::fake();
        $this->post(route('register'), $this->registrationData())->assertRedirect();
        $firstId = User::where('email', 'shareholder@example.test')->firstOrFail()->shareholderProfile->shareholder_number;

        $this->post(route('logout'));
        $this->post(route('register'), $this->registrationData([
            'name' => 'Second Shareholder',
            'phone_number' => '+2348099988776',
            'email' => 'second@example.test',
        ]))->assertRedirect();

        $secondId = User::where('email', 'second@example.test')->firstOrFail()->shareholderProfile->shareholder_number;

        $this->assertNotSame($firstId, $secondId);
        $this->assertDatabaseCount('shareholder_profiles', 2);
    }

    public function test_registration_requires_complete_valid_input(): void
    {
        $this->from(route('register'))
            ->post(route('register'), [])
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors([
                'name',
                'phone_number',
                'email',
                'residential_address',
                'date_of_birth',
                'profile_photo',
                'password',
                'transaction_pin',
            ]);

        $this->assertSame(0, User::count());
    }

    public function test_email_and_phone_login_and_logout_work(): void
    {
        $user = User::factory()->create([
            'email' => 'login@example.test',
            'password' => 'SolarSecurePassword9',
            'email_verified_at' => now(),
        ]);
        $user->shareholderProfile()->create([
            'shareholder_number' => 'WS-LOGIN-0001',
            'phone_number' => '+2348012345678',
        ]);

        $this->post(route('login'), [
            'identifier' => $user->email,
            'password' => 'SolarSecurePassword9',
            'remember' => '1',
        ])->assertRedirect(route('profile.show'));
        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();

        $this->post(route('login'), [
            'identifier' => '08012345678',
            'password' => 'SolarSecurePassword9',
        ])->assertRedirect(route('profile.show'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_throttles_repeated_invalid_credentials(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login'), [
                'identifier' => 'unknown@example.test',
                'password' => 'IncorrectPassword9',
            ]);
        }

        $this->from(route('login'))
            ->post(route('login'), [
                'identifier' => 'unknown@example.test',
                'password' => 'IncorrectPassword9',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('identifier');
    }

    public function test_signed_email_verification_marks_the_account_verified(): void
    {
        $user = User::factory()->create(['email_verified_at' => null]);
        $user->shareholderProfile()->create([
            'shareholder_number' => 'WS-VERIFY-0001',
            'phone_number' => '+2348012345678',
        ]);
        $url = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(30),
            ['id' => $user->id, 'hash' => sha1($user->getEmailForVerification())],
        );

        $this->actingAs($user)->get($url)->assertRedirect(route('profile.show'));

        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $user->id,
            'type' => ShareholderInAppNotification::class,
        ]);
    }

    public function test_phone_otp_expires_and_cannot_be_reused(): void
    {
        $profile = $this->verifiedProfile();
        $service = app(PhoneOtpService::class);
        $issued = $service->issue($profile);

        $this->assertNotNull($issued['development_code']);
        $this->assertNotSame($issued['development_code'], $issued['challenge']->code_hash);
        $this->assertTrue(Hash::check($issued['development_code'], $issued['challenge']->code_hash));

        $issued['challenge']->update(['expires_at' => now()->subMinute()]);

        $this->actingAs($profile->user)
            ->from(route('profile.phone'))
            ->post(route('profile.phone.verify'), ['code' => $issued['development_code']])
            ->assertRedirect(route('profile.phone'))
            ->assertSessionHasErrors('code');

        $this->assertNull($profile->fresh()->phone_verified_at);
    }

    public function test_phone_and_identity_verification_pages_render_for_the_owner(): void
    {
        $profile = $this->verifiedProfile();

        $this->actingAs($profile->user)
            ->get(route('profile.phone'))
            ->assertOk()
            ->assertSee('Phone number to verify');

        $this->get(route('profile.identity'))
            ->assertOk()
            ->assertSee('Identity verification')
            ->assertSee('not started');
    }

    public function test_face_verification_is_explicitly_unavailable_until_a_real_provider_is_configured(): void
    {
        $profile = $this->verifiedProfile();
        $service = app(FaceVerificationService::class);

        $this->assertFalse($service->isConfigured());
        $this->assertSame('unconfigured', $service->providerName());
        $this->assertSame('not_started', $service->status($profile));

        $this->actingAs($profile->user)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee('Face verification')
            ->assertSee('not started');

        $this->actingAs($profile->user)
            ->get(route('profile.identity'))
            ->assertOk()
            ->assertSee('Face verification unavailable')
            ->assertSee('No approved face-verification provider is configured');
    }

    public function test_phone_otp_is_one_time_and_sets_phone_verification(): void
    {
        $profile = $this->verifiedProfile();
        $issued = app(PhoneOtpService::class)->issue($profile);

        $this->actingAs($profile->user)
            ->post(route('profile.phone.verify'), ['code' => $issued['development_code']])
            ->assertRedirect(route('profile.show'));

        $this->assertNotNull($profile->fresh()->phone_verified_at);
        $this->assertNotNull($issued['challenge']->fresh()->consumed_at);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $profile->user_id,
            'type' => \App\Notifications\ShareholderInAppNotification::class,
        ]);

        $this->from(route('profile.phone'))
            ->post(route('profile.phone.verify'), ['code' => $issued['development_code']])
            ->assertRedirect(route('profile.phone'))
            ->assertSessionHasErrors('code');
    }

    public function test_phone_change_is_applied_only_after_otp_verification(): void
    {
        $profile = $this->verifiedProfile();
        $issued = app(PhoneOtpService::class)->issue($profile, '+2348099988776');

        $this->assertSame('+2348012345678', $profile->fresh()->phone_number);

        $this->actingAs($profile->user)
            ->post(route('profile.phone.verify'), ['code' => $issued['development_code']])
            ->assertRedirect(route('profile.show'));

        $this->assertSame('+2348099988776', $profile->fresh()->phone_number);
    }

    public function test_transaction_pin_change_requires_password_and_current_pin(): void
    {
        $profile = $this->verifiedProfile();
        $profile->update(['transaction_pin_hash' => Hash::make('123456')]);

        $this->actingAs($profile->user)
            ->post(route('profile.pin'), [
                'current_password' => 'SolarSecurePassword9',
                'current_pin' => '123456',
                'transaction_pin' => '654321',
                'transaction_pin_confirmation' => '654321',
            ])
            ->assertRedirect();

        $profile->refresh();
        $this->assertTrue(Hash::check('654321', $profile->transaction_pin_hash));
        $this->assertFalse(Hash::check('123456', $profile->transaction_pin_hash));
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $profile->user_id,
            'type' => ShareholderInAppNotification::class,
        ]);
    }

    public function test_password_change_requires_the_current_password(): void
    {
        $profile = $this->verifiedProfile();

        $this->actingAs($profile->user)
            ->from(route('profile.show'))
            ->post(route('profile.password'), [
                'current_password' => 'SolarSecurePassword9',
                'password' => 'NewSolarPassword8',
                'password_confirmation' => 'NewSolarPassword8',
            ])
            ->assertRedirect(route('profile.show'));

        $this->assertTrue(Hash::check('NewSolarPassword8', $profile->user->fresh()->password));
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $profile->user_id,
            'type' => ShareholderInAppNotification::class,
        ]);
    }

    public function test_password_reset_flow_uses_laravel_reset_notifications(): void
    {
        Notification::fake();
        $this->configureMailProvider();
        $user = User::factory()->create(['email' => 'reset@example.test']);

        $this->post(route('password.email'), ['email' => $user->email])->assertRedirect();
        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_valid_password_reset_token_changes_password(): void
    {
        $user = User::factory()->create(['email' => 'password-reset@example.test']);
        $token = Password::createToken($user);

        $this->post(route('password.store'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NewSolarPassword8',
            'password_confirmation' => 'NewSolarPassword8',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('NewSolarPassword8', $user->fresh()->password));
    }

    public function test_private_identity_documents_are_uploaded_and_not_public(): void
    {
        $profile = $this->verifiedProfile();
        $file = UploadedFile::fake()->createWithContent('identity.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF");

        $this->actingAs($profile->user)
            ->post(route('profile.identity.store'), [
                'consent' => '1',
                'documents' => [$file],
            ])
            ->assertRedirect(route('profile.identity'));

        $document = IdentityDocument::firstOrFail();
        Storage::disk('private')->assertExists($document->storage_path);
        Storage::disk('public')->assertMissing($document->storage_path);
        $this->assertSame('pending', IdentityVerification::firstOrFail()->status);
    }

    public function test_profile_routes_only_expose_the_authenticated_shareholder(): void
    {
        $first = $this->verifiedProfile('WS-PRIVATE-0001', 'private-one@example.test');
        $second = $this->verifiedProfile('WS-PRIVATE-0002', 'private-two@example.test', '+2348099988776');

        $this->actingAs($second->user)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee('private-two@example.test')
            ->assertDontSee('private-one@example.test');

        $this->assertNotSame($first->id, $second->id);
    }

    public function test_identity_review_is_forbidden_without_company_admin_role(): void
    {
        $profile = $this->verifiedProfile();

        $this->actingAs($profile->user)
            ->get(route('admin.identity-reviews.index'))
            ->assertForbidden();
    }

    public function test_company_admin_review_hashes_identity_reference_and_records_history(): void
    {
        $profile = $this->verifiedProfile('WS-REVIEW-0001', 'review@example.test');
        $verification = $profile->identityVerifications()->create([
            'verification_type' => 'manual',
            'status' => 'pending',
            'consent_recorded_at' => now(),
        ]);
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $role = Role::create(['name' => 'company_admin', 'scope' => 'company']);
        $admin->roles()->attach($role);

        $this->actingAs($admin)
            ->post(route('admin.identity-reviews.review', $verification), [
                'status' => 'approved',
                'identity_reference' => 'NIN-EXAMPLE-001',
                'review_notes' => 'Manually verified.',
            ])
            ->assertRedirect();

        $profile->refresh();
        $this->assertSame('verified', $profile->status);
        $this->assertSame(
            hash_hmac('sha256', 'NIN-EXAMPLE-001', (string) config('app.key')),
            $profile->verified_person_key,
        );
        $this->assertDatabaseHas('identity_verification_status_histories', [
            'identity_verification_id' => $verification->id,
            'from_status' => 'pending',
            'to_status' => 'approved',
        ]);
        $this->assertDatabaseMissing('shareholder_profiles', ['verified_person_key' => 'NIN-EXAMPLE-001']);
    }

    public function test_already_verified_identity_cannot_approve_a_second_profile(): void
    {
        $firstProfile = $this->verifiedProfile('WS-DUPLICATE-0001', 'first-identity@example.test');
        $secondProfile = $this->verifiedProfile('WS-DUPLICATE-0002', 'second-identity@example.test', '+2348099988776');
        $firstProfile->update([
            'verified_person_key' => hash_hmac('sha256', 'SAME-IDENTITY-REF', (string) config('app.key')),
        ]);
        $verification = $secondProfile->identityVerifications()->create([
            'verification_type' => 'manual',
            'status' => 'pending',
            'consent_recorded_at' => now(),
        ]);
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $role = Role::create(['name' => 'company_admin', 'scope' => 'company']);
        $admin->roles()->attach($role);

        $this->actingAs($admin)
            ->from(route('admin.identity-reviews.index'))
            ->post(route('admin.identity-reviews.review', $verification), [
                'status' => 'approved',
                'identity_reference' => 'SAME-IDENTITY-REF',
            ])
            ->assertRedirect(route('admin.identity-reviews.index'))
            ->assertSessionHasErrors('identity_reference');

        $this->assertSame('pending', $verification->fresh()->status);
        $this->assertNull($secondProfile->fresh()->verified_person_key);
    }

    private function verifiedProfile(
        string $shareholderNumber = 'WS-OTP-0001',
        string $email = 'otp@example.test',
        string $phoneNumber = '+2348012345678',
    ): ShareholderProfile {
        $user = User::factory()->create([
            'email' => $email,
            'password' => 'SolarSecurePassword9',
            'email_verified_at' => now(),
        ]);

        return $user->shareholderProfile()->create([
            'shareholder_number' => $shareholderNumber,
            'phone_number' => $phoneNumber,
        ]);
    }

    private function registrationData(array $overrides = []): array
    {
        return array_replace([
            'name' => 'Test Shareholder',
            'phone_number' => '08012345678',
            'email' => 'shareholder@example.test',
            'residential_address' => 'Test residential address, Lagos.',
            'date_of_birth' => '1990-01-15',
            'profile_photo' => UploadedFile::fake()->createWithContent(
                'profile.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+j+5sAAAAASUVORK5CYII='),
            ),
            'password' => 'SolarSecurePassword9',
            'password_confirmation' => 'SolarSecurePassword9',
            'transaction_pin' => '123456',
            'transaction_pin_confirmation' => '123456',
        ], $overrides);
    }

    private function configureMailProvider(): void
    {
        config([
            'communications.email_enabled' => true,
            'mail.default' => 'smtp',
            'mail.mailers.smtp.transport' => 'smtp',
            'mail.mailers.smtp.host' => 'smtp.waks-solar.test',
            'mail.from.address' => 'notifications@waks-solar.test',
        ]);
    }
}
