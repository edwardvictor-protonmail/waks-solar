<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AnnouncementAdministrationController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\CertificateManagementController;
use App\Http\Controllers\Admin\DepartmentManagementController;
use App\Http\Controllers\Admin\DepartmentManagerController;
use App\Http\Controllers\Admin\DepartmentOfferingAdministrationController;
use App\Http\Controllers\Admin\DistributionPolicyReviewController;
use App\Http\Controllers\Admin\FinancialReportAdministrationController;
use App\Http\Controllers\Admin\IdentityReviewController;
use App\Http\Controllers\Admin\OwnershipReviewController;
use App\Http\Controllers\Admin\PaymentReviewController;
use App\Http\Controllers\Admin\ShareholderAdministrationController;
use App\Http\Controllers\Admin\ShareholderApplicationAdministrationController;
use App\Http\Controllers\Admin\ShareholderLevelAdministrationController;
use App\Http\Controllers\Admin\SupportTicketAdministrationController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\VerifyEmailController;
use App\Http\Controllers\CertificateDownloadController;
use App\Http\Controllers\CertificateVerificationController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\DepartmentDashboardController;
use App\Http\Controllers\DepartmentDistributionPolicyController;
use App\Http\Controllers\DepartmentFinancialEntryController;
use App\Http\Controllers\DepartmentFinancialReportController;
use App\Http\Controllers\FinancialReportDownloadController;
use App\Http\Controllers\IdentityVerificationController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PhoneOtpController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ShareholderApplicationController;
use App\Http\Controllers\ShareholderDashboardController;
use App\Http\Controllers\ShareholderNotificationController;
use App\Http\Controllers\SupportAttachmentController;
use App\Http\Controllers\SupportTicketController;
use App\Models\Announcement;
use App\Models\Department;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $departments = Department::query()
        ->where('status', 'active')
        ->where('is_published', true)
        ->orderBy('name')
        ->limit(8)
        ->get();
    $activeDepartmentCount = Department::query()
        ->where('status', 'active')
        ->where('is_published', true)
        ->count();
    $departmentCategoryCount = Department::query()->count();
    $announcements = Announcement::query()
        ->publiclyPublished()
        ->with('department:id,name,slug')
        ->latest('published_at')
        ->limit(3)
        ->get();

    return view('welcome', compact(
        'departments',
        'activeDepartmentCount',
        'departmentCategoryCount',
        'announcements',
    ));
})->name('home');

Route::view('/how-shareholding-works', 'pages.how-shareholding')->name('how.shareholding');
Route::view('/transparency', 'pages.transparency')->name('transparency');
Route::get('/announcements', [AnnouncementController::class, 'index'])->name('announcements');
Route::view('/about', 'pages.about')->name('about');
Route::view('/contact', 'pages.contact')->name('contact');
Route::view('/privacy', 'pages.privacy')->name('privacy');
Route::view('/terms', 'pages.terms')->name('terms');
Route::get('/certificates/verify/{token}', [CertificateVerificationController::class, 'show'])
    ->middleware('throttle:30,1')
    ->name('certificates.verify');

Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->middleware('throttle:5,1');
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:10,1');
    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->middleware('throttle:3,1')->name('password.email');
    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])->middleware('throttle:5,1')->name('password.store');
});

Route::middleware(['auth', 'account.active'])->group(function () {
    Route::get('/verify-email', EmailVerificationPromptController::class)->name('verification.notice');
    Route::get('/verify-email/{id}/{hash}', VerifyEmailController::class)
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('verification.send');
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});

Route::middleware(['auth', 'account.active', 'verified'])->group(function () {
    Route::get('/department-dashboards', [DepartmentDashboardController::class, 'index'])
        ->name('departments.dashboard.index');

    Route::middleware('can:view-department-finances,department')
        ->prefix('/departments/{department:slug}/dashboard')
        ->group(function () {
            Route::get('', [DepartmentDashboardController::class, 'show'])->name('departments.dashboard');
            Route::get('/shareholders', [DepartmentDashboardController::class, 'shareholders'])
                ->name('departments.dashboard.shareholders');
            Route::get('/financial-entries', [DepartmentFinancialEntryController::class, 'index'])
                ->name('departments.dashboard.financial-entries');
            Route::post('/financial-entries', [DepartmentFinancialEntryController::class, 'store'])
                ->middleware('can:manage-department-finances,department')
                ->name('departments.dashboard.financial-entries.store');
            Route::post('/financial-entries/{entry}/review', [DepartmentFinancialEntryController::class, 'review'])
                ->middleware('can:manage-department-finances,department')
                ->name('departments.dashboard.financial-entries.review');
            Route::post('/financial-entries/{entry}/reverse', [DepartmentFinancialEntryController::class, 'reverse'])
                ->middleware('can:manage-department-finances,department')
                ->name('departments.dashboard.financial-entries.reverse');
            Route::get('/reports', [DepartmentFinancialReportController::class, 'index'])
                ->name('departments.dashboard.reports');
            Route::post('/reports', [DepartmentFinancialReportController::class, 'store'])
                ->middleware('can:manage-department-finances,department')
                ->name('departments.dashboard.reports.store');
            Route::get('/reports/export.csv', [DepartmentFinancialReportController::class, 'csv'])
                ->name('departments.dashboard.reports.csv');
            Route::get('/reports/export.pdf', [DepartmentFinancialReportController::class, 'pdf'])
                ->name('departments.dashboard.reports.pdf');
            Route::get('/reports/publications/{report}', [DepartmentFinancialReportController::class, 'publication'])
                ->name('departments.dashboard.publication');
            Route::get('/distribution-policies', [DepartmentDistributionPolicyController::class, 'index'])
                ->name('departments.dashboard.distribution-policies');
            Route::post('/distribution-policies', [DepartmentDistributionPolicyController::class, 'store'])
                ->middleware('can:manage-department-finances,department')
                ->name('departments.dashboard.distribution-policies.store');
            Route::post('/distributions', [DepartmentFinancialEntryController::class, 'recordDistribution'])
                ->middleware('can:manage-department-finances,department')
                ->name('departments.dashboard.distributions.store');
            Route::post('/distributions/{distribution}/review', [DepartmentFinancialEntryController::class, 'reviewDistribution'])
                ->middleware('can:manage-department-finances,department')
                ->name('departments.dashboard.distributions.review');
        });

    Route::get('/dashboard', [ShareholderDashboardController::class, 'index'])->name('shareholder.dashboard');
    Route::get('/dashboard/departments', [ShareholderDashboardController::class, 'departments'])->name('shareholder.dashboard.departments');
    Route::get('/dashboard/departments/{reference}', [ShareholderDashboardController::class, 'department'])->name('shareholder.dashboard.department');
    Route::get('/dashboard/payments', [ShareholderDashboardController::class, 'payments'])->name('shareholder.dashboard.payments');
    Route::get('/dashboard/certificates', [ShareholderDashboardController::class, 'certificates'])->name('shareholder.dashboard.certificates');
    Route::get('/dashboard/distributions', [ShareholderDashboardController::class, 'distributions'])->name('shareholder.dashboard.distributions');
    Route::get('/dashboard/notifications', [ShareholderNotificationController::class, 'index'])->name('shareholder.dashboard.notifications');
    Route::post('/dashboard/notifications/{notification}/read', [ShareholderNotificationController::class, 'read'])
        ->middleware('throttle:30,1')
        ->name('shareholder.dashboard.notifications.read');

    Route::get('/support', [SupportTicketController::class, 'index'])->name('support.tickets.index');
    Route::get('/support/tickets/create', [SupportTicketController::class, 'create'])->name('support.tickets.create');
    Route::post('/support/tickets', [SupportTicketController::class, 'store'])
        ->middleware('throttle:5,10')
        ->name('support.tickets.store');
    Route::get('/support/tickets/{ticket:reference}', [SupportTicketController::class, 'show'])->name('support.tickets.show');
    Route::post('/support/tickets/{ticket:reference}/messages', [SupportTicketController::class, 'reply'])
        ->middleware('throttle:10,10')
        ->name('support.tickets.reply');
    Route::get('/support/attachments/{attachment}', SupportAttachmentController::class)
        ->name('support.attachments.download');

    Route::post('/applications/{reference}/payments', [PaymentController::class, 'start'])
        ->middleware('throttle:5,1')
        ->name('payments.start');
    Route::get('/certificates/{certificate}/download', CertificateDownloadController::class)
        ->name('certificates.download');
    Route::post('/payments/{payment:reference}/sandbox/{outcome}', [PaymentController::class, 'simulate'])
        ->middleware('throttle:10,1')
        ->name('payments.sandbox.simulate');

    Route::get('/applications', [ShareholderApplicationController::class, 'index'])->name('applications.index');
    Route::get('/applications/{reference}', [ShareholderApplicationController::class, 'show'])->name('applications.show');
    Route::post('/applications/{reference}/cancel', [ShareholderApplicationController::class, 'cancel'])
        ->middleware('throttle:5,1')
        ->name('applications.cancel');
    Route::get('/departments/{department:slug}/apply/{offering}', [ShareholderApplicationController::class, 'create'])
        ->name('applications.create');
    Route::post('/departments/{department:slug}/apply/{offering}', [ShareholderApplicationController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('applications.store');

    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile', [ProfileController::class, 'update'])->middleware('throttle:10,1')->name('profile.update');
    Route::get('/profile/photo', [ProfileController::class, 'photo'])->name('profile.photo');
    Route::post('/profile/password', [ProfileController::class, 'changePassword'])->middleware('throttle:5,1')->name('profile.password');
    Route::post('/profile/transaction-pin', [ProfileController::class, 'changePin'])->middleware('throttle:5,1')->name('profile.pin');
    Route::get('/profile/phone-verification', [PhoneOtpController::class, 'create'])->name('profile.phone');
    Route::post('/profile/phone-verification/send', [PhoneOtpController::class, 'send'])->middleware('throttle:3,10')->name('profile.phone.send');
    Route::post('/profile/phone-verification/verify', [PhoneOtpController::class, 'verify'])->middleware('throttle:8,10')->name('profile.phone.verify');
    Route::get('/profile/identity-verification', [IdentityVerificationController::class, 'create'])->name('profile.identity');
    Route::post('/profile/identity-verification', [IdentityVerificationController::class, 'store'])
        ->middleware('throttle:3,10')
        ->name('profile.identity.store');
});

Route::middleware(['auth', 'account.active', 'verified', 'can:review-identity'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/identity-reviews', [IdentityReviewController::class, 'index'])->name('identity-reviews.index');
        Route::post('/identity-reviews/{verification}/review', [IdentityReviewController::class, 'review'])
            ->middleware('throttle:20,1')
            ->name('identity-reviews.review');
        Route::get('/identity-documents/{document}', [IdentityReviewController::class, 'download'])
            ->name('identity-documents.download');
    });

Route::middleware(['auth', 'account.active', 'verified', 'can:manage-departments'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/departments', [DepartmentManagementController::class, 'index'])->name('departments.index');
        Route::get('/departments/create', [DepartmentManagementController::class, 'create'])->name('departments.create');
        Route::post('/departments', [DepartmentManagementController::class, 'store'])->name('departments.store');
        Route::get('/departments/{department}/edit', [DepartmentManagementController::class, 'edit'])->name('departments.edit');
        Route::put('/departments/{department}', [DepartmentManagementController::class, 'update'])->name('departments.update');
        Route::post('/departments/{department}/archive', [DepartmentManagementController::class, 'archive'])
            ->middleware('throttle:10,1')
            ->name('departments.archive');
        Route::get('/departments/{department}/managers', [DepartmentManagerController::class, 'index'])->name('departments.managers.index');
        Route::post('/departments/{department}/managers', [DepartmentManagerController::class, 'store'])->name('departments.managers.store');
        Route::delete('/departments/{department}/managers/{assignment}', [DepartmentManagerController::class, 'revoke'])
            ->name('departments.managers.revoke');
    });

Route::middleware(['auth', 'account.active', 'verified', 'can:access-company-admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/applications', [ShareholderApplicationAdministrationController::class, 'index'])->name('applications.index');
    });

Route::middleware(['auth', 'account.active', 'verified', 'can:manage-shareholders'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/shareholders', [ShareholderAdministrationController::class, 'index'])->name('shareholders.index');
        Route::get('/shareholders/export.csv', [ShareholderAdministrationController::class, 'export'])->name('shareholders.export');
        Route::get('/shareholders/export.pdf', [ShareholderAdministrationController::class, 'exportPdf'])->name('shareholders.export.pdf');
        Route::get('/shareholders/{shareholder}', [ShareholderAdministrationController::class, 'show'])->name('shareholders.show');
        Route::post('/shareholders/{shareholder}/status', [ShareholderAdministrationController::class, 'status'])
            ->middleware('throttle:10,1')
            ->name('shareholders.status');
    });

Route::middleware(['auth', 'account.active', 'verified', 'can:manage-share-levels'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/share-levels', [ShareholderLevelAdministrationController::class, 'index'])->name('share-levels.index');
        Route::put('/share-levels/{level}', [ShareholderLevelAdministrationController::class, 'update'])
            ->middleware('throttle:10,1')
            ->name('share-levels.update');
    });

Route::middleware(['auth', 'account.active', 'verified', 'can:manage-department-offerings'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/department-offerings', [DepartmentOfferingAdministrationController::class, 'index'])
            ->name('department-offerings.index');
        Route::post('/department-offerings/{offering}/suspend', [DepartmentOfferingAdministrationController::class, 'suspend'])
            ->middleware('throttle:10,1')
            ->name('department-offerings.suspend');
    });

Route::middleware(['auth', 'account.active', 'verified', 'can:manage-support-tickets'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/support-tickets', [SupportTicketAdministrationController::class, 'index'])->name('support-tickets.index');
        Route::put('/support-tickets/{ticket}', [SupportTicketAdministrationController::class, 'update'])
            ->middleware('throttle:20,1')
            ->name('support-tickets.update');
    });

Route::middleware(['auth', 'account.active', 'verified', 'can:manage-announcements'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/announcements', [AnnouncementAdministrationController::class, 'index'])->name('announcements.index');
        Route::post('/announcements', [AnnouncementAdministrationController::class, 'store'])->name('announcements.store');
        Route::get('/announcements/{announcement}/edit', [AnnouncementAdministrationController::class, 'edit'])->name('announcements.edit');
        Route::put('/announcements/{announcement}', [AnnouncementAdministrationController::class, 'update'])->name('announcements.update');
        Route::post('/announcements/{announcement}/publish', [AnnouncementAdministrationController::class, 'publish'])
            ->middleware('throttle:10,1')
            ->name('announcements.publish');
        Route::post('/announcements/{announcement}/unpublish', [AnnouncementAdministrationController::class, 'unpublish'])
            ->middleware('throttle:10,1')
            ->name('announcements.unpublish');
        Route::post('/announcements/{announcement}/archive', [AnnouncementAdministrationController::class, 'archive'])
            ->middleware('throttle:10,1')
            ->name('announcements.archive');
    });

Route::middleware(['auth', 'account.active', 'verified', 'can:manage-financial-reports'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/financial-reports', [FinancialReportAdministrationController::class, 'index'])
            ->name('financial-reports.index');
        Route::post('/financial-reports/{report}/publish', [FinancialReportAdministrationController::class, 'publish'])
            ->middleware('throttle:10,1')
            ->name('financial-reports.publish');
        Route::post('/financial-reports/{report}/unpublish', [FinancialReportAdministrationController::class, 'unpublish'])
            ->middleware('throttle:10,1')
            ->name('financial-reports.unpublish');
    });

Route::middleware(['auth', 'account.active', 'verified', 'can:view-audit-logs'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
    });

Route::middleware(['auth', 'account.active', 'verified', 'can:manage-distribution-policies'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/distribution-policies', [DistributionPolicyReviewController::class, 'index'])
            ->name('distribution-policies.index');
        Route::post('/distribution-policies/{policy}/review', [DistributionPolicyReviewController::class, 'review'])
            ->middleware('throttle:20,1')
            ->name('distribution-policies.review');
    });

Route::middleware(['auth', 'account.active', 'verified', 'can:review-payments'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/payment-reviews', [PaymentReviewController::class, 'index'])->name('payment-reviews.index');
        Route::post('/payments/{payment:reference}/review', [PaymentReviewController::class, 'review'])
            ->middleware('throttle:20,1')
            ->name('payments.review');
    });

Route::middleware(['auth', 'account.active', 'verified', 'can:review-ownership'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/ownership-reviews', [OwnershipReviewController::class, 'index'])->name('ownership-reviews.index');
        Route::post('/ownership-reviews/{application:reference}', [OwnershipReviewController::class, 'review'])
            ->middleware('throttle:20,1')
            ->name('ownership-reviews.review');
    });

Route::middleware(['auth', 'account.active', 'verified', 'can:manage-certificates'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/certificates', [CertificateManagementController::class, 'index'])->name('certificates.index');
        Route::get('/certificates/{certificate}/download', [CertificateManagementController::class, 'download'])
            ->name('certificates.download');
        Route::post('/certificates/{certificate}/issue', [CertificateManagementController::class, 'issue'])
            ->middleware('throttle:10,1')
            ->name('certificates.issue');
        Route::post('/certificates/{certificate}/replace', [CertificateManagementController::class, 'replace'])
            ->middleware('throttle:5,1')
            ->name('certificates.replace');
        Route::post('/certificates/{certificate}/revoke', [CertificateManagementController::class, 'revoke'])
            ->middleware('throttle:5,1')
            ->name('certificates.revoke');
        Route::post('/certificates/{certificate}/expire', [CertificateManagementController::class, 'expire'])
            ->middleware('throttle:5,1')
            ->name('certificates.expire');
    });

Route::get('/departments', [DepartmentController::class, 'index'])->name('departments.index');

Route::get('/departments/{department:slug}/reports/{report}', FinancialReportDownloadController::class)
    ->scopeBindings()
    ->name('departments.reports.download');

Route::get('/departments/{department:slug}', [DepartmentController::class, 'show'])->name('departments.show');

Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'application' => config('app.name'),
        'timezone' => config('app.timezone'),
    ]);
});
