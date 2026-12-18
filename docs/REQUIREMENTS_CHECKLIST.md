# WAKS SOLAR Requirements Checklist

This checklist distinguishes implemented code from real-world activation. A completed workflow does not mean company data, approvals, or external providers have been supplied.

Status meanings:

- **Implemented** — application functionality exists and has focused test or project verification.
- **Partial** — some of the requested behavior exists, but a code or operational gap remains.
- **Blocked** — intentionally unavailable until required company approval, data, or provider configuration is supplied.
- **Pending operations** — application work exists but deployment or host configuration remains.
- **Foundation** — project infrastructure exists; production readiness has not been established.

| Requirement | Phase | Status and remaining work |
|---|---|---|
| Laravel/PHP foundation and compatible tooling | 01 | Foundation; production deployment has not been verified. |
| MySQL configuration, Lagos timezone, Nigerian locale conventions | 01 | Foundation/implemented locally; production database and deployment configuration remain pending. |
| Blade, Tailwind CSS, Vite, responsive layouts and project architecture documentation | 01, 13A–13B | Implemented. The project alignment record notes that `.github/copilot-instructions.md` and `docs/WAKS_SOLAR_PRODUCT_SPEC.md` were not supplied in the workspace. |
| Twenty initial department categories and administrator management | 02, 10 | Implemented. The live homepage currently reports 20 categories but 0 active published departments. |
| Public directory and reusable department pages | 02, 13A | Implemented; requires approved department content, images, and publication before departments appear publicly. |
| Small, Middle and Big contribution levels (₦50,000 / ₦200,000 / ₦500,000) | 02, 10 | Implemented as contribution amounts; they do not imply ownership units or percentages. |
| Registration fields, shareholder ID, password/PIN hashing and duplicate checks | 04 | Implemented and tested. Email verification is bypassed only in the local preview configuration; restore it for a real deployment. |
| Email and phone verification | 04, 11 | Partial: email verification workflow exists; local preview bypass is enabled. Phone OTP is simulated for development/testing; a production SMS provider is not configured. |
| Face verification and provider-backed identity checks | 04, 12 | Blocked pending an approved provider, credentials, consent, and compliance requirements. |
| Application lifecycle, duplicate protection and accepted-terms snapshots | 03 | Workflow implemented. Live applications are blocked because there are currently no active approved offerings, terms versions, or allocation rules. |
| Separate payment review and ownership approval | 03, 08, 10 | Implemented as separate workflows; payment alone does not establish ownership. |
| Shareholder dashboard, private records, payment history and certificates | 05 | Implemented with owner-scoped records; displayed totals depend on verified and approved records. |
| Independent department dashboards and manager restrictions | 06, 10 | Implemented with department-scoped access; useful operational data depends on active departments and supplied records. |
| Certificate lifecycle, PDF downloads and QR verification | 07, 10 | Workflow implemented. Official issuance is blocked until approved company branding is configured; the required company name, logo, and authorized signature have not been supplied. |
| Provider-independent sandbox and signed/idempotent sandbox events | 08 | Implemented for local/testing simulation only; sandbox activity is not a real payment. |
| Real hosted/tokenized payment checkout and supported live payment methods | 08 | Blocked: no gateway has been selected or configured and live collection remains disabled. |
| Wallet balances, deposits, withdrawals and transfers | 08 | Not implemented, intentionally; requires an approved wallet operating model. Verified transaction history is available separately. |
| Department income, expenses, operating costs and historical financial reports | 09 | Workflows, exact-kobo accounting, review history, CSV/PDF reports, and exports are implemented. Actual company records must be supplied and approved. |
| Approved profit distributions and shareholder entitlements | 09 | Distribution review is implemented but unavailable until an effective company-approved policy exists. Individual entitlements are not inferred or invented. |
| Administrator panel, department management, shareholder reviews and manager assignments | 10 | Implemented with permission checks, decision history, and audit records. |
| Shareholder and financial exports | 10 | Shareholder CSV and PDF exports are permission-gated and audited; financial CSV/PDF exports are available through authorized routes. |
| In-app notifications, email and SMS | 11 | In-app notifications are implemented. Real email requires a usable mail provider; SMS is simulated until an approved provider is configured. |
| Announcements, scheduling, complaints and private attachments | 11 | Workflows and access controls are implemented. Production scheduling requires the host to run Laravel's scheduler. |
| Private identity-document storage and downloads | 04, 12 | Private storage and authorized access are implemented. A formal retention/cleanup policy still needs company/legal direction. |
| Audit history, server-side authorization, IDOR protection and exact monetary storage | 08–12 | Application-level histories, authorization controls, and integer-kobo accounting are implemented and covered by focused tests; this is not a claim of professional penetration testing. |
| Production security and operations | 12 | Pending operations: production environment/debug settings, restricted database credentials, HTTPS/session configuration, queue/scheduler workers, and provider setup must be reviewed before launch. |
| Official logo, company identity, legal approvals and approved financial data | 07–13A | Blocked pending company-supplied assets, records, policies, and approvals. The public site uses a text wordmark rather than an invented official logo. |
| Public and private visual redesign | 13A–13B | Implemented in the existing Blade/Tailwind/Vite stack; the current public page correctly shows empty states where no approved departments or notices are published. |

## Current operational snapshot — 18 December 2026

Recheck live database values before publication; these counts can change as approved records are added.

- The public homepage currently shows **0 active departments**, **0 published notices**, and 20 department categories.
- No approved offerings, terms versions, or ownership-allocation rules are available, so live share applications and ownership allocation remain disabled.
- No real payment, SMS, or face-verification provider is configured. Live investment collection remains disabled.
- Official company branding, an authorized certificate signature, approved financial records, and an effective distribution policy are still required.

