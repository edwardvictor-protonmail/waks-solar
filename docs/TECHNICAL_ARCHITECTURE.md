# WAKS SOLAR Technical Architecture

## Core stack

- Laravel 12 with PHP 8.2
- Blade and JavaScript
- Tailwind CSS 4 through Vite 7
- MySQL 8 where available, or the approved MySQL-compatible production service
- Laravel Sanctum for API authentication where needed
- Database-backed queues, cache and sessions where configured

PostgreSQL, alternate frameworks and Firebase/Supabase are excluded.

## Recommended module boundaries

- Identity and accounts
- Departments
- Offerings and approved terms
- Applications
- Payments and reconciliation
- Ownership and certificates
- Department finance and distributions
- Notifications and support
- Audit and administration

Implement reusable services and domain records rather than department-specific controllers or database schemas.

## Trust boundaries

- Public routes expose only intentionally public and approved information.
- Shareholders receive only their own data.
- Department managers receive only explicitly assigned department data.
- Administrators receive privileged tools only for explicitly granted capabilities.
- Sensitive downloads, exports and certificate actions require route middleware and server-side authorization.
- Payment webhooks require provider verification and idempotency.

## Financial integrity

Use integer kobo or a documented exact-decimal strategy. Use database transactions for payment, ownership and financial adjustments. Never use floating-point arithmetic. Historical values and accepted terms must be snapshotted. Financial and audit history must not be erased; use reversals and status history.

## Integration boundaries

- No payment provider is selected. Payment gateways implement a provider-independent adapter contract; the local/test sandbox creates HMAC-signed mock events and is explicitly not real-money collection.
- Live collection is disabled by default. A future gateway requires owner approval, legal/compliance confirmation, and hosted/tokenized checkout before its SDK or credentials are added.
- Provider webhook signatures and server-side transaction verification are required. Provider events are idempotent and only allowlisted metadata is persisted; raw webhook bodies, card details, CVV/CVC, ATM PINs and online-banking passwords are never stored.
- Payment statuses and their history are separate from application and ownership states. A verified payment moves an application to administrator review; it cannot grant ownership. Refund and reversal events remain in transaction history and require review.
- Payment review decisions are recorded as append-only reconciliation records with the reviewer and mandatory reason. Payment approval advances the application only to `payment_approved`; ownership approval is a separate permission-gated workflow.
- Ownership decisions require a current effective allocation rule with a recorded approving reviewer. Rule data uses `allocations_by_level`, keyed by the central shareholder-level code, with `ownership_units` and/or `ownership_percentage` as exact decimal strings. Approval records snapshot the rule version, raw rule-data SHA-256, allocation values and required reviewer count. No allocation is inferred from contribution amounts.
- `OWNERSHIP_APPROVALS_REQUIRED` configures the number of distinct reviewers required. The initial reviewer count defaults to one; higher policy requirements must be set by the company before review. Each reviewer records a separate immutable decision.
- Ownership certificates are created only after the application, payment and ownership record reach their approved states. PDFs are stored on the private disk and downloaded only by the shareholder or an authorized administrator. Public QR verification uses a random bearer token whose SHA-256 hash is stored; the public response reveals certificate status, number and issue date only.
- Certificate assets are intentionally not fabricated. Set `CERTIFICATE_COMPANY_NAME` to the approved legal company name and `CERTIFICATE_LOGO_PATH` to an approved local PNG, JPEG or SVG before issuing documents. `CERTIFICATE_SIGNATURE_PATH` and `CERTIFICATE_SIGNATORY_NAME` are optional and appear only when supplied. Until required branding is configured, final ownership can be recorded while its certificate remains pending and unissued.
- `barryvdh/laravel-dompdf` 3.1.2 was selected for the fixed A4 certificate layout after evaluating the maintained `spatie/laravel-pdf` wrapper. Dompdf supports this Laravel 12/PHP 8.2 application without a headless browser runtime; the Spatie wrapper's browser-based route adds Chrome/Browsershot deployment requirements. `chillerlan/php-qrcode` 6.0.1 generates SVG QR codes without GD. The PDF renderer has remote-resource and PHP execution disabled.
- No wallet balance, deposits, withdrawals or transfers are enabled without an approved operating model.
- Email and SMS providers are optional and must be explicitly configured.
- The database notification channel records shareholder events immediately. Email notifications use Laravel's queued notification channel only when a real mail transport and sender address are configured; message content is generic and excludes account, identity, payment and ownership details. An unconfigured `log`/`array` mailer is not treated as delivery, and queued email is not represented as delivered until the mail provider processes it. A production queue worker is required. Set `SHAREHOLDER_EMAIL_NOTIFICATIONS_ENABLED=false` to disable these emails or `true` to require an explicitly valid mail configuration.
- SMS uses a provider contract independent of phone-OTP. Production remains unconfigured until an approved provider is selected; the local/testing fake reports `simulated` and never represents delivery.
- Identity-document and face verification requires an approved third-party provider and legal consent.
- PDF certificates use approved company assets and signatory data supplied later.

## Foundation only

This document defines direction only. It does not authorize provider onboarding, live payments, public offers or the processing of identity documents.

## Database architecture

The application uses normalized MySQL tables for departments, shareholder profiles, identity-verification metadata, roles and permissions, offerings and terms, applications, payment attempts/events/reconciliation, ownership approvals and records, certificates, financial ledger entries, report publications, distributions, notifications, announcements, support tickets and audit events. Initial departments and contribution levels are idempotently seeded. All amounts are stored as integer kobo with a currency code. Allocation fields are nullable until formally approved. Restrictive foreign keys protect financial and status history from accidental parent deletion. A unique nullable verified-person key supports one verified account per person; the future verification workflow must store a keyed HMAC, never a raw identity number or an unkeyed digest.

The application and PHPUnit both use MySQL. The local XAMPP database is `waks_solar`; automated tests use the separate `test` schema and must never target the application database. Prepare the test schema with additive migrations before running PHPUnit; feature tests use database transactions and do not reset or wipe schemas. The local `.env` uses the XAMPP root account with an empty password only because the owner explicitly selected that for this development machine; this is not acceptable for a public/production deployment. Replace it with a restricted database account and strong secret before exposing the app publicly. Database migrations must be backed up and reviewed before production execution.

Production deployments must set `APP_ENV=production`, `APP_DEBUG=false`, and enforce HTTPS. Session cookies default to the Secure attribute in production; verify `SESSION_SECURE_COOKIE=true` when configuring HTTPS termination or proxies.

Shareholder application submission is one transaction that snapshots the applicant identity, central level amount, approved terms content and hash, allocation-rule reference, acceptance, and status history. An offer is eligible only when its department is published and active, its central level is enabled with a matching integer-kobo amount/currency, and the linked terms and allocation rule are currently approved and effective. A unique submission key and a shareholder-profile row lock make retries safe and prevent concurrent duplicate active applications for the same department and level. Payment and ownership are never created by application submission; status transitions require matching verified/reconciled payment records and a separately approved ownership record.

Payment transactions reference their application so the shareholder ID, application reference, department, share level and exact amount remain queryable through normalized relationships. Payment method and provider references are recorded on each attempt. Unique provider-event references, a transaction row lock, signature verification and a server-side provider verification adapter make webhook processing idempotent. Local/test sandbox transactions are labelled as simulations, do not collect money, and never advance beyond administrator review.

The private shareholder dashboard scopes applications, payment history, ownership, certificates, distributions and notifications to the authenticated user's shareholder profile. Contribution totals require matching signed provider evidence, a successful transaction, and administrator reconciliation; pending, failed, refunded and reversed transactions are excluded. Ownership units are shown per department and are not combined across different allocation rules. Distribution records are department-level ledger entries, not individual shareholder entitlements; the dashboard never estimates or allocates personal payouts.

## Department finance management

Department finance pages and exports are restricted to company administrators and users with an active department-manager assignment carrying the required finance permission. Queries and mutations remain scoped to the department route binding; a manager cannot access another department by changing a URL or record identifier. Manager assignments are retained with start/end dates and audit events.

Manually recorded income, expenses and operating costs are stored as integer kobo, begin in a pending state, and require a different assigned finance manager to approve or reject them with a reason. Status changes are retained in history. Approved entries are corrected through a separately reviewed reversal rather than edits or deletion. Dashboard totals and report exports include approved ledger entries only, and use signed reversal accounting.

Daily, monthly, annual and custom-range reports include database-backed summaries and CSV/A4 PDF exports. Spreadsheet text is guarded against formula execution. Dashboard charts are generated from the same real ledger data and retain an accessible monthly table alternative. Distribution submissions are unavailable until a department policy has a recorded company-administrator approval and is effective; each distribution also requires independent review. The application records department-level distributions only and does not calculate shareholder entitlements or projected returns.

## Company administration

The company control panel is permission-gated and exposes separate pages for real operational metrics, applications, shareholders and identity-case links, contribution-level configuration, department offer withdrawal, financial report publication, announcements, support tickets and audit history. Global company roles receive these permissions through the idempotent role seeder; department-scoped roles do not receive global permissions or credential controls. Department managers can only view departments with an active assignment.

Account restriction/restoration, level configuration, department archive, offering suspension, complaint assignment/status changes, announcement publication, financial-report publication/withdrawal and other administrative workflows record a mandatory reason where the action warrants one. Historical account/level/offer/support/report state is stored in additive history tables. Department archiving hides the page and pauses future applications without removing historical records. Department images use the public storage disk and are uploaded only by an authorized company administrator.

Successful company-administrator logins are written to the audit stream. AuditLog model instances reject ordinary update and delete operations; administrator-facing routes are read-only and filter/paginate existing events. Sensitive account pages and administrative operations are protected by company-scoped permission gates, and a suspended shareholder account is logged out on its next authenticated request.

## Communications and support

Notifications are stored on the intended user through Laravel's database notification channel. Event handlers resolve recipients from the server-side shareholder profile, application, ownership record or department audience; browser-supplied recipient IDs are never accepted. Notification links are resolved against the recipient's own records or approved public resources before redirecting. Verification and password-reset requests do not send mail through the default `log`/`array` transport or report that a message was delivered when no provider is configured.

Announcements remain database records and retain publication/audit history. Administrators can edit drafts, publish immediately, schedule approved publication, withdraw or archive notices. The scheduler checks due notices each minute; production hosting must run Laravel's scheduler (`php artisan schedule:run`) once per minute. A scheduled department notice is cancelled if that department is no longer active.

Support tickets, messages and attachment metadata are database-backed. Uploaded files are restricted to PDF/JPEG/PNG, stored on the private disk, and downloaded only by the ticket owner or a user with the support-management permission. Shareholders see only their own public messages and status timestamps; internal staff notes and their attachment links are never rendered to shareholders.
