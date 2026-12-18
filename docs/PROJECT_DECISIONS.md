# WAKS SOLAR Project Decisions

## Fixed decisions

- Laravel Blade application; no React, Vue or Inertia.
- MySQL is the required production database.
- The application timezone is Africa/Lagos.
- Laravel locale conventions use en-NG with en fallback.
- Money is expressed in Nigerian naira and stored using integer kobo or an equivalent exact strategy.
- The 20 listed departments are initial records, not separate applications or product categories.
- The initial contribution levels are NGN 50,000, NGN 200,000 and NGN 500,000.
- A contribution amount is not a share percentage or unit count.
- Live offers and live collection are disabled until legal/compliance and payment-provider approvals exist.
- Payment-provider selection remains unresolved; the labelled mock is local/test-only and disabled by default.
- Passwords and transaction PINs must be securely hashed.
- Sensitive provider secrets must remain outside source control.
- Financial and audit history is never erased.

## Unresolved decisions requiring owner approval

- Approved company name, logo and authoritative public identity.
- Official company registration details, address and authorized signatory.
- Legal authority to make public ownership offerings.
- SEC and Nigerian compliance requirements.
- Approved ownership allocation rules and formal offering terms.
- Funding targets and department development information.
- Approved identity-verification provider and consent/retention process.
- Approved payment gateway, merchant account and hosted checkout configuration.
- Whether a shareholder ledger/wallet is operationally justified.
- Email and SMS providers.
- Production MySQL host, database name and credentials.
- Production storage, backup and disaster-recovery provider.
- Certificate numbering and authorized printing/security process.
- Final visual assets and fonts.
- External public-site fonts: Bunny Fonts has been selected provisionally for Cormorant Garamond and Manrope to avoid bundling unlicensed or oversized assets. The company must approve the final font delivery method and privacy/performance assessment.
