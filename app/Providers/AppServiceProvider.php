<?php

namespace App\Providers;

use App\Contracts\Payments\PaymentGateway;
use App\Contracts\Payments\SandboxPaymentSimulator;
use App\Contracts\PhoneOtpProvider;
use App\Contracts\SmsProvider;
use App\Contracts\FaceVerificationProvider;
use App\Models\Department;
use App\Models\User;
use App\Services\DepartmentFinanceAccess;
use App\Services\Payments\SandboxPaymentGateway;
use App\Services\Payments\UnconfiguredPaymentGateway;
use App\Services\PhoneOtp\DevelopmentFakePhoneOtpProvider;
use App\Services\PhoneOtp\UnconfiguredPhoneOtpProvider;
use App\Services\Sms\DevelopmentFakeSmsProvider;
use App\Services\Sms\UnconfiguredSmsProvider;
use App\Services\FaceVerification\UnconfiguredFaceVerificationProvider;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use App\Models\AuditLog;

class AppServiceProvider extends ServiceProvider
{
    private function developmentProvidersAllowed(): bool
    {
        if ($this->app->environment('testing')) {
            return true;
        }

        if (! $this->app->environment('local')) {
            return false;
        }

        if (! app()->bound('request')) {
            return false;
        }

        $host = strtolower((string) app('request')->getHost());

        return in_array($host, ['localhost', '127.0.0.1', '::1'], true);
    }

    public function register(): void
    {
        $this->app->bind(FaceVerificationProvider::class, function (): FaceVerificationProvider {
            return new UnconfiguredFaceVerificationProvider;
        });

        $this->app->bind(PhoneOtpProvider::class, function () {
            if ($this->developmentProvidersAllowed()) {
                return new DevelopmentFakePhoneOtpProvider;
            }

            return new UnconfiguredPhoneOtpProvider;
        });

        $this->app->bind(SmsProvider::class, function () {
            if ($this->developmentProvidersAllowed()) {
                return new DevelopmentFakeSmsProvider;
            }

            return new UnconfiguredSmsProvider;
        });

        $this->app->bind(PaymentGateway::class, function ($app): PaymentGateway {
            if ($this->developmentProvidersAllowed()
                && $app->environment(['local', 'testing'])
                && config('payments.provider') === 'sandbox') {
                return $app->make(SandboxPaymentGateway::class);
            }

            return $app->make(UnconfiguredPaymentGateway::class);
        });

        $this->app->bind(
            SandboxPaymentSimulator::class,
            fn ($app): SandboxPaymentSimulator => $app->make(PaymentGateway::class),
        );
    }

    public function boot(): void
    {
        $isCompanyAdministrator = fn (User $user): bool => $user->roles()
            ->where('name', 'company_admin')
            ->where('scope', 'company')
            ->exists();

        Gate::define('review-identity', $isCompanyAdministrator);
        Gate::define('manage-departments', $isCompanyAdministrator);
        Gate::define('review-payments', fn ($user): bool => $user->hasPermission('payments.review'));
        Gate::define('review-ownership', fn ($user): bool => $user->hasPermission('ownership.review'));
        Gate::define('manage-certificates', fn ($user): bool => $user->hasPermission('certificates.manage'));
        Gate::define(
            'view-department-finances',
            fn (User $user, Department $department): bool => app(DepartmentFinanceAccess::class)->canView($user, $department),
        );
        Gate::define(
            'manage-department-finances',
            fn (User $user, Department $department): bool => app(DepartmentFinanceAccess::class)->canManage($user, $department),
        );
        Gate::define('manage-distribution-policies', $isCompanyAdministrator);
        Gate::define('access-company-admin', fn (User $user): bool => $user->hasPermission('admin.dashboard.view'));
        Gate::define('manage-shareholders', fn (User $user): bool => $user->hasPermission('shareholders.manage'));
        Gate::define('manage-share-levels', fn (User $user): bool => $user->hasPermission('share-levels.manage'));
        Gate::define('manage-support-tickets', fn (User $user): bool => $user->hasPermission('support-tickets.manage'));
        Gate::define('manage-announcements', fn (User $user): bool => $user->hasPermission('announcements.manage'));
        Gate::define('manage-financial-reports', fn (User $user): bool => $user->hasPermission('financial-reports.manage'));
        Gate::define('manage-department-offerings', fn (User $user): bool => $user->hasPermission('department-offerings.manage'));
        Gate::define('view-audit-logs', fn (User $user): bool => $user->hasPermission('audit-logs.view'));

        Event::listen(Login::class, function (Login $event): void {
            if (! $event->user->roles()
                ->where('name', 'company_admin')
                ->where('scope', 'company')
                ->exists()) {
                return;
            }

            AuditLog::create([
                'actor_id' => $event->user->getAuthIdentifier(),
                'event' => 'administrator.login',
                'auditable_type' => User::class,
                'auditable_id' => $event->user->getAuthIdentifier(),
                'metadata' => ['guard' => $event->guard],
                'ip_address' => request()->ip(),
                'occurred_at' => now(),
            ]);
        });

        Event::listen(Verified::class, function (Verified $event): void {
            app(\App\Services\ShareholderNotificationDelivery::class)->notify(
                $event->user,
                'Email verified',
                'Your email verification is complete and your account is up to date.',
                ['type' => 'profile'],
            );
        });
    }
}
