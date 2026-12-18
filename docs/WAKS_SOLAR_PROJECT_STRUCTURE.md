# WAKS SOLAR Project Structure

## Phase 01 alignment record

This document describes the existing Laravel application as inspected on 17 December 2026. It is not a new architecture and does not replace the implementation modules already present.

The requested tutor files `.github/copilot-instructions.md` and `docs/WAKS_SOLAR_PRODUCT_SPEC.md` were not present in the workspace. This record therefore aligns against the existing product and technical documentation in `docs/` plus the application implementation.

## Technology baseline

- Laravel 12
- PHP 8.2
- Blade templates
- Tailwind CSS 4
- Vite 7
- JavaScript
- Chart.js
- MySQL-compatible database
- Local MySQL database: `waks_solar`
- PHPUnit 11
- Africa/Lagos application timezone
- English locale with Nigerian conventions

No React, Vue, Inertia, PostgreSQL, Firebase or Supabase implementation is part of the application.

## Public application

### Public routes

| Route | Purpose |
|---|---|
| `/` | Database-backed public homepage |
| `/departments` | Database-backed department directory |
| `/departments/{department}` | Reusable public department page |
| `/announcements` | Approved public announcements |
| `/how-shareholding-works` | Public shareholding process |
| `/transparency` | Ownership and publication transparency |
| `/about` | Public company information |
| `/contact` | Public contact page |
| `/privacy` | Privacy information |
| `/terms` | Terms page |
| `/certificates/verify/{token}` | Minimal public certificate verification |
| `/health` | Application health response |

The public department and homepage pages do not introduce product or inventory hierarchy. Department records remain independent shareholder ownership categories.

## Authentication and accounts

Authentication is implemented in `app/Http/Controllers/Auth/` and the views under `resources/views/auth/`.

Key routes:

- `/register`
- `/login`
- `/logout`
- `/forgot-password`
- `/reset-password/{token}`
- `/verify-email`
- `/email/verification-notification`

Account features include:

- Shareholder registration
- Profile photograph upload
- Password hashing
- Transaction PIN hashing
- Email verification
- Development phone OTP challenge support
- Identity document upload and private storage
- Password and PIN changes
- Account suspension middleware

Primary implementation:

- `app/Http/Controllers/Auth/`
- `app/Http/Controllers/ProfileController.php`
- `app/Http/Controllers/PhoneOtpController.php`
- `app/Http/Controllers/IdentityVerificationController.php`
- `app/Models/ShareholderProfile.php`
- `app/Models/IdentityVerification.php`
- `app/Models/PhoneOtpChallenge.php`

## Shareholder application module

`app/Http/Controllers/ShareholderApplicationController.php` implements the application lifecycle.

Key routes:

- `/applications`
- `/applications/{reference}`
- `/applications/{reference}/cancel`
- `/departments/{department}/apply/{offering}`

The module snapshots shareholder, department, level, amount, currency, accepted terms and allocation-rule data. It prevents duplicate active submissions and keeps application status history.

An application does not create payment or ownership records.

Primary models:

- `ShareholderApplication`
- `ApplicationStatusHistory`
- `ShareholderLevel`
- `DepartmentOffering`
- `DepartmentOfferingStatusHistory`
- `TermsVersion`
- `TermsAcceptance`
- `AllocationRule`
- `AllocationRuleApproval`

## Payment module

Payment routes and controllers are under `app/Http/Controllers/PaymentController.php` and `app/Http/Controllers/PaymentWebhookController.php`.

Key routes:

- `/applications/{reference}/payments`
- `/payments/{payment}/sandbox/{outcome}`
- `/api/payment-webhooks/{provider}`

The implementation uses a provider-independent adapter contract, signed and idempotent sandbox events, server-side verification evidence and transaction status history.

Live collection is disabled. The sandbox is explicitly simulated and does not represent real money.

Primary models:

- `PaymentTransaction`
- `PaymentTransactionStatusHistory`
- `PaymentProviderEvent`
- `PaymentReconciliation`

Primary services:

- `app/Services/Payments/`
- `app/Contracts/Payments/`

Payment records are separate from ownership and legal ownership approval.

## Ownership and certificates

Ownership approval and certificates are separate from payment approval.

Primary controllers:

- `app/Http/Controllers/Admin/PaymentReviewController.php`
- `app/Http/Controllers/Admin/OwnershipReviewController.php`
- `app/Http/Controllers/Admin/CertificateManagementController.php`
- `app/Http/Controllers/CertificateDownloadController.php`
- `app/Http/Controllers/CertificateVerificationController.php`

Primary models:

- `OwnershipApproval`
- `OwnershipRecord`
- `Certificate`
- `CertificateStatusHistory`

Primary services:

- `app/Services/OwnershipApprovalService.php`
- `app/Services/OwnershipAllocationResolver.php`
- `app/Services/CertificateIssuanceService.php`

Certificates are stored privately. Public verification exposes only minimal verification data. Certificate assets and signatory information remain external company approvals.

## Shareholder dashboard

The private shareholder dashboard is implemented by `app/Http/Controllers/ShareholderDashboardController.php` and `app/Http/Controllers/ShareholderNotificationController.php`.

Key routes:

- `/dashboard`
- `/dashboard/departments`
- `/dashboard/departments/{reference}`
- `/dashboard/payments`
- `/dashboard/certificates`
- `/dashboard/distributions`
- `/dashboard/notifications`
- `/profile`
- `/support`

Dashboard totals only include provider-verified and reconciled payments plus separately approved ownership records. Dashboard and certificate data are scoped to the authenticated shareholder.

Views are under:

- `resources/views/layouts/shareholder.blade.php`
- `resources/views/shareholder/`
- `resources/views/profile/`
- `resources/views/support/`

## Department finance module

Department finance is implemented with reusable department routes rather than department-specific controllers.

Key routes:

- `/department-dashboards`
- `/departments/{department}/dashboard`
- `/departments/{department}/dashboard/financial-entries`
- `/departments/{department}/dashboard/reports`
- `/departments/{department}/dashboard/distribution-policies`

The module provides:

- Department overview
- Approved income, expense and operating-cost summaries
- Independent review
- Reversals instead of silent financial edits
- Daily, monthly, annual and custom reports
- CSV and PDF exports
- Approved distribution records
- Department development records

Primary implementation:

- `app/Http/Controllers/DepartmentDashboardController.php`
- `app/Http/Controllers/DepartmentFinancialEntryController.php`
- `app/Http/Controllers/DepartmentFinancialReportController.php`
- `app/Http/Controllers/DepartmentDistributionPolicyController.php`
- `app/Services/DepartmentFinanceAccess.php`
- `app/Services/DepartmentFinancialEntryService.php`
- `app/Services/DepartmentFinancialSummaryService.php`
- `app/Services/DistributionRecordService.php`
- `resources/views/layouts/department-dashboard.blade.php`
- `resources/views/departments/`

Department access is resolved through route-scoped gates and active department-manager assignments.

## Company administration

Company administration is permission-gated and located under `/admin`.

Main route groups:

- `/admin`
- `/admin/departments`
- `/admin/shareholders`
- `/admin/share-levels`
- `/admin/department-offerings`
- `/admin/identity-reviews`
- `/admin/payment-reviews`
- `/admin/ownership-reviews`
- `/admin/certificates`
- `/admin/financial-reports`
- `/admin/distribution-policies`
- `/admin/support-tickets`
- `/admin/announcements`
- `/admin/audit-logs`

Primary implementation:

- `app/Http/Controllers/Admin/`
- `resources/views/layouts/admin.blade.php`
- `resources/views/admin/`
- `app/Models/AuditLog.php`
- `app/Models/Role.php`
- `app/Models/Permission.php`
- `app/Models/DepartmentManagerAssignment.php`

The role seeder separates company-administrator permissions from department-scoped finance permissions.

## Notifications and support

Database notifications and support tickets are implemented by:

- `app/Http/Controllers/ShareholderNotificationController.php`
- `app/Http/Controllers/SupportTicketController.php`
- `app/Http/Controllers/Admin/SupportTicketAdministrationController.php`
- `app/Services/ShareholderNotificationDelivery.php`
- `app/Services/ShareholderAudienceNotifier.php`
- `app/Models/SupportTicket.php`
- `app/Models/SupportMessage.php`
- `app/Models/SupportAttachment.php`

Support attachments use private storage and route authorization. Internal support messages remain hidden from shareholders.

Email notifications use Laravel notifications only when a valid mail configuration is explicitly enabled. Development SMS and OTP providers are fake/simulated until real providers are configured.

## Database structure

The application uses additive MySQL migrations. The migration files are grouped around:

1. Users and Laravel framework tables.
2. Shareholder foundation.
3. Shareholder applications and terms.
4. Financial and support tables.
5. Authentication fields.
6. Department updates.
7. Application workflow.
8. Payment history.
9. Ownership and certificate reviews.
10. Department finance.
11. Company administration.
12. Communications and support workflows.

Important relationships:

- `users` → `shareholder_profiles`
- `shareholder_profiles` → `shareholder_applications`
- `departments` → `shareholder_applications`
- `shareholder_levels` → `shareholder_applications`
- `shareholder_applications` → `payment_transactions`
- `payment_transactions` → `payment_provider_events`
- `payment_transactions` → `payment_reconciliations`
- `shareholder_applications` → `ownership_approvals`
- `ownership_approvals` → `ownership_records`
- `ownership_records` → `certificates`
- `departments` → `financial_entries`
- `departments` → `financial_report_publications`
- `departments` → `distribution_records`
- `departments` → `department_manager_assignments`
- `users` → `support_tickets` and notifications

Financial amounts use integer kobo and the exact `NGN` currency code.

Status histories preserve application, payment, ownership, certificate, financial, announcement, offering, support and account changes. Restrictive foreign keys protect historical records.

## Seeded baseline data

The database seeders create:

- Twenty initial departments.
- Small Shareholder — 50,000 NGN.
- Middle Shareholder — 200,000 NGN.
- Big Shareholder — 500,000 NGN.

The central level records are disabled until department offerings and approved terms/rules are configured. Departments also begin in an unpublished/draft state where no approved publication information exists.

## Authorization model

The application distinguishes:

- Public visitors.
- Verified shareholders.
- Department finance managers.
- Company administrators.
- Permission-specific review staff.

Gate definitions are in `app/Providers/AppServiceProvider.php`.

Department finance routes require an active department assignment and the appropriate finance permission. Company routes use explicit permissions or the company-admin role.

Sensitive downloads and private uploads are protected with server-side authorization rather than public storage URLs.

## Frontend structure

Public frontend:

- `resources/views/layouts/public.blade.php`
- `resources/views/components/site-navigation.blade.php`
- `resources/views/components/site-footer.blade.php`
- `resources/views/welcome.blade.php`
- `resources/views/pages/departments/`
- `resources/views/pages/announcements.blade.php`

Private frontend:

- `resources/views/layouts/shareholder.blade.php`
- `resources/views/layouts/department-dashboard.blade.php`
- `resources/views/layouts/admin.blade.php`
- `resources/views/components/auth-shell.blade.php`

The visual foundation is implemented in `resources/css/app.css` and `resources/js/app.js`.

## Verified Phase 01 state

### Confirmed working

- Laravel starts with MySQL selected.
- All migrations are applied.
- MySQL connectivity is confirmed by `migrate:status`.
- 119 application routes are registered.
- Twenty departments and three central share levels are seeded.
- Registration, login, email verification, OTP simulation and profile security flows exist.
- Shareholder dashboard records are owner-scoped.
- Department finance routes are assignment-scoped.
- Payment, ownership, certificate and support workflows are connected.
- Company-administrator, department-manager and audit workflows exist.
- Complete frontend production build works.
- Public storage symlink was missing and has now been created.

### Test state

The complete PHPUnit suite was run successfully:

- 97 tests passed.
- 847 assertions passed.

The suite covers authentication, database relationships, applications, payments, ownership, certificates, shareholder privacy, department finance, company administration, announcements and support.

### Remaining external approvals

- Approved company legal identity and authority.
- Approved public ownership allocation rules.
- Approved department funding targets and public descriptions.
- Approved payment gateway and merchant account.
- Approved mail, SMS and identity-verification providers.
- Approved certificate company name, logo and signatory assets.
- Production database account credentials.
- Production storage, backup and disaster recovery.
- Laravel queue and scheduler operations.
- Professional penetration testing and legal/compliance certification.

Live payment collection and live public investment offers remain disabled.

## Phase 02 department verification

The live MySQL `departments` table was checked against the twenty departments specified for WAKS SOLAR.

Verified departments:

1. Hotels Department — `hotels`
2. Hospitals Department — `hospitals`
3. Rental Houses Department — `rental-houses`
4. Rental Shops Department — `rental-shops`
5. Vehicles Department — `vehicles`
6. Farms Department — `farms`
7. Livestock and Mammals Department — `livestock-and-mammals`
8. Poultry and Chicken Farming Department — `poultry-and-chicken-farming`
9. Pure Water Department — `pure-water`
10. Pottery Department — `pottery`
11. Book and Publishing Department — `book-and-publishing`
12. Furniture Department — `furniture`
13. Warehouses Department — `warehouses`
14. Provision Stores Department — `provision-stores`
15. Palm Oil Department — `palm-oil`
16. Rice Farming Department — `rice-farming`
17. Bakery Department — `bakery`
18. Fishing Department — `fishing`
19. Solar Energy Business Department — `solar-energy-business`
20. Construction and Property Development Department — `construction-and-property-development`

Each live record has a unique name and slug. The live records currently have `draft` status and are unpublished; therefore, no public department is presented as active or open for applications until an authorized administrator changes its publication state.

Department pages use `DepartmentController` and the reusable `pages.departments.index` / `pages.departments.show` views. Administrator creation and update workflows remain dynamic and do not require separate implementations for additional departments.

## Phase 03 share-purchase application verification

The shareholder application workflow was verified as implemented and database-backed.

Central shareholder levels:

- Small Shareholder — 5,000,000 kobo (₦50,000).
- Middle Shareholder — 20,000,000 kobo (₦200,000).
- Big Shareholder — 50,000,000 kobo (₦500,000).

The live levels are currently disabled. The live database also has no department offerings, terms versions or allocation rules. Therefore, no department can expose a live application, and no live application or investment collection flow is active.

The application workflow preserves:

- Applicant name and shareholder number snapshots.
- Department, level, exact integer-kobo amount and currency snapshots.
- A unique ULID/UUID-backed submission key.
- Terms-version content and SHA-256 snapshots.
- Accepted terms records.
- Application status and status-history records.
- Owner-scoped application and cancellation routes.

Public offerings become eligible only when the department and central level are enabled, an approved matching terms version is intact, and a currently effective approved allocation rule exists. A successful application or payment does not create ownership.

Status transitions require the corresponding verified and reconciled records before advancing from payment or ownership states. Live collection remains disabled until company, legal and provider approvals are supplied.

## Phase 04 registration and identity verification

Registration and authentication are implemented through the Laravel controllers and validation requests.

Verified behaviors include:

- Full registration fields, profile photograph upload and exact PIN/password hashing.
- Unique shareholder IDs and duplicate email/phone prevention.
- Email and phone verification.
- Expiring, single-use hashed OTP challenges.
- Login and OTP rate limiting.
- Password and PIN changes through authenticated profile routes.
- Private profile photographs and identity documents.
- Identity statuses: not started, pending, approved, rejected and more information required.
- Server-side owner and administrator authorization for private records.

Face verification is provider-independent and currently unavailable. The profile photograph is presentation data only and is not treated as biometric verification. No fake face match or approval is created. A real approved provider will need to implement `App\Contracts\FaceVerificationProvider`, be bound in `AppServiceProvider`, and provide explicit consent, provider status, provider reference and verified status fields.

## Phase 05 personal shareholder dashboard

The private shareholder dashboard is owner-scoped and database-backed.

Verified dashboard information includes:

- Reconciled, provider-verified successful payment totals.
- Approved ownership record totals and counts.
- Joined department counts.
- Pending application counts.
- Ownership-approved application counts.
- Recent private payments and notifications.
- Email, phone, identity and face-verification status.

The My Departments view shows application status, ownership status, selected level, verified contribution and certificate availability. Payment history supports status, department and text search filters, with pagination. Certificates are restricted to approved ownership and issued files are privately downloadable.

Distributions show only approved distribution records for departments in which the shareholder has approved ownership. The dashboard does not calculate or promise individual entitlements or future returns.

Notification links are resolved against the authenticated shareholder's own records and public approved content only.

## Phase 06 independent department dashboards

Department dashboards remain separated through `DepartmentFinanceAccess` and route-model gates.

Verified department dashboard capabilities include:

- Real shareholder registration, payment and approved ownership counts.
- Official funding target and database-calculated progress.
- Approved ownership units only when every approved ownership record supplies units.
- Department income, expense, operating-cost and reconciled-ledger totals.
- Independent financial records and reports.
- Approved distribution records.
- Approved published development updates.

The new department Shareholders page lists applications, shareholder number/level, application status, ownership status and certificate status for the selected department only. It does not expose email addresses, residential addresses, identity documents or document review metadata.

Department managers are restricted to active assignments. Company administrators retain company-wide access only through explicit company-administrator authorization.

## Phase 07 shareholder certificates

Certificate issuance is guarded by verified/reconciled payment evidence, approved ownership, a formally approved allocation rule and the configured distinct-reviewer count.

Certificates use:

- Private storage.
- Unique certificate numbers.
- Random bearer verification tokens hashed before database storage.
- DomPDF A4 landscape layout.
- SVG QR verification links.
- Public status-only verification.
- Replacement, revocation and expiry status history.

Certificate branding remains external configuration. Issuance is blocked until an approved company name and approved company logo are configured. Signature data is optional and is displayed only when supplied.

## Phase 08 payment and wallet verification

The payment architecture is provider-independent and has one implemented local/testing adapter:

- Sandbox provider: development and testing simulation only.
- Unconfigured provider: rejects initiation and webhook processing.
- Live collection: disabled.

The sandbox explicitly signs mock webhooks with HMAC-SHA256, validates amount/currency/reference details, is idempotent and quarantines mismatches for administrator review. Refund and reversal events remain payment-history records and do not create ownership.

The bank transfer, card, Mastercard and digital-wallet labels in the project requirements are not represented as live operational methods. The application only presents a payment option when the local sandbox is enabled in a local/testing environment. Production has no selected gateway, hosted checkout or provider credentials.

No wallet, stored balance, deposit, withdrawal or transfer subsystem exists. Shareholders can view verified transaction history and reconciled payment totals; no wallet balance is invented.

Required before live collection:

- Company-authorized payment provider selection.
- Gateway merchant account and credentials.
- Hosted or tokenized checkout integration.
- Real webhook verification and server-side transaction lookup.
- Regulatory/compliance approval.
- Explicit production collection configuration.

## Phase 09 profit and financial reporting

Department financial reporting is database-backed and exact-kobo based.

Implemented and verified capabilities include:

- Department-specific income, expense and operating-cost records.
- Pending, approval/rejection and independent-review workflows.
- Reversal-based corrections instead of silent financial record deletion.
- Daily, monthly, annual and custom date-range reports.
- Income, expense, operating-cost and reconciled-balance summaries.
- Safe CSV exports and A4 landscape PDF exports.
- Formula-injection protection for spreadsheet text.
- Approved distribution records that require an effective company policy and independent review.
- Persisted report submissions in private storage, pending company publication review.
- Report status history and audit events.

The financial trend chart uses only approved ledger records and remains accompanied by an accessible table alternative.

## Phase 10 administrator control panel

The company administration dashboard uses live database counts and permission-gated route groups.

Completed and verified administration capabilities include:

- Department creation, editing, publication, suspension, archive and manager assignment.
- Shareholder search, filtering, status restriction/restoration and identity review links.
- Shareholder-level configuration with audit history.
- Separate payment and ownership review workflows.
- Certificate listing, issuance, replacement, revocation and expiry.
- Financial report and distribution review.
- Complaint assignment and announcement/development-update publication.
- Append-only audit logs and administrator-login audit events.
- Permission-gated and audited shareholder CSV/PDF exports that exclude identity documents and residential address data.
- Existing department financial CSV and PDF exports through authorized department/administrator routes.

Development progress and milestones use the existing announcement category `development_update`, not invented dashboard values.

## Phase 11 notifications and announcements

The notification system combines Laravel database notifications, optional generic email notifications and a provider-independent SMS boundary.

Verified behaviors include:

- Registration and email-verification notifications.
- Phone-OTP success notifications.
- Password and transaction-PIN security alerts.
- Payment initiation and verified-payment notifications.
- Payment and ownership review notifications.
- Certificate issuance and revocation notifications.
- Department and company announcement targeting.
- Scheduled and immediate announcement publication.
- Approved-distribution notifications for department owners.
- Support-ticket submission and update notifications.

Only the intended shareholder, department audience or company audience receives each event. Notification links are validated against ownership or public publication state.

Email is not reported as delivered unless a real usable mail transport is configured. SMS production remains unconfigured; local/testing delivery is explicitly simulated.

## Phase 12 security and transparency review

A high-confidence security review found that the local/development environment can activate fake OTP, SMS and sandbox payment bindings and expose debug details if deployed unchanged.

Corrections completed:

- Development OTP, SMS and payment bindings now require testing mode or a loopback request host (`localhost`, `127.0.0.1`, `::1`) in local environments.
- Non-loopback local requests resolve fake providers as unconfigured.
- Production environments resolve fake providers as unconfigured regardless of request host.
- Live collection remains disabled.
- Private downloads remain authorization-gated.
- Password and PIN values remain hashed.
- Payment and webhook mismatches remain quarantined or rejected.
- Audit logs reject ordinary updates and deletion.

The complete suite passed with 101 tests and 889 assertions. The frontend production build and Blade compilation also passed.

External production deployment requirements remain:

- Set `APP_ENV=production` and `APP_DEBUG=false`.
- Configure a restricted database account and strong application key.
- Configure HTTPS and `SESSION_SECURE_COOKIE=true`.
- Replace the development mail/SMS/payment/face providers with approved providers.
- Configure production certificate branding and legal identity.
- Run queues and schedulers under production hosting.
- Complete external legal/compliance approval and professional penetration testing before live collection.
