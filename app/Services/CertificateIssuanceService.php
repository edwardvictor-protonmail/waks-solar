<?php

namespace App\Services;

use App\Enums\CertificateStatus;
use App\Exceptions\CertificateBrandingUnavailableException;
use App\Models\AuditLog;
use App\Models\Certificate;
use App\Models\OwnershipApproval;
use App\Models\OwnershipRecord;
use App\Models\PaymentTransaction;
use App\Models\ShareholderApplication;
use App\Models\User;
use App\Services\Payments\VerifiedPaymentEvidence;
use App\Services\ShareholderNotificationDelivery;
use Barryvdh\DomPDF\Facade\Pdf;
use chillerlan\QRCode\QRCode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class CertificateIssuanceService
{
    public function __construct(private readonly VerifiedPaymentEvidence $paymentEvidence) {}

    public function createPending(OwnershipRecord $ownershipRecord, User $actor): Certificate
    {
        return DB::transaction(function () use ($ownershipRecord, $actor): Certificate {
            $record = OwnershipRecord::query()->lockForUpdate()->findOrFail($ownershipRecord->id);
            $this->assertApprovedOwnership($record);

            $current = $record->certificates()
                ->whereIn('status', [CertificateStatus::PENDING->value, CertificateStatus::ISSUED->value])
                ->latest('id')
                ->first();

            if ($current !== null) {
                return $current;
            }

            $certificate = $record->certificates()->create([
                'certificate_number' => 'WKS-CERT-'.Str::upper((string) Str::ulid()),
                'verification_token_hash' => hash('sha256', random_bytes(32)),
                'status' => CertificateStatus::PENDING->value,
            ]);
            $certificate->statusHistory()->create([
                'changed_by' => $actor->id,
                'from_status' => null,
                'to_status' => CertificateStatus::PENDING->value,
                'reason' => 'Certificate record created after final ownership approval.',
                'changed_at' => now(),
            ]);

            return $certificate;
        });
    }

    public function createReplacement(Certificate $certificate, User $actor, string $reason): Certificate
    {
        if (trim($reason) === '') {
            throw ValidationException::withMessages([
                'reason' => 'A replacement reason is required.',
            ]);
        }

        return DB::transaction(function () use ($certificate, $actor, $reason): Certificate {
            $original = Certificate::query()->lockForUpdate()->findOrFail($certificate->id);

            if ($original->status !== CertificateStatus::ISSUED->value) {
                throw ValidationException::withMessages([
                    'certificate' => 'Only an issued certificate can be replaced.',
                ]);
            }

            $record = OwnershipRecord::query()->lockForUpdate()->findOrFail($original->ownership_record_id);
            $this->assertApprovedOwnership($record);

            if ($record->certificates()
                ->where('status', CertificateStatus::PENDING->value)
                ->exists()) {
                throw ValidationException::withMessages([
                    'certificate' => 'A certificate replacement is already pending.',
                ]);
            }

            $replacement = $record->certificates()->create([
                'certificate_number' => 'WKS-CERT-'.Str::upper((string) Str::ulid()),
                'verification_token_hash' => hash('sha256', random_bytes(32)),
                'status' => CertificateStatus::PENDING->value,
                'replacement_of_certificate_id' => $original->id,
                'replacement_reason' => trim($reason),
            ]);
            $replacement->statusHistory()->create([
                'changed_by' => $actor->id,
                'from_status' => null,
                'to_status' => CertificateStatus::PENDING->value,
                'reason' => trim($reason),
                'changed_at' => now(),
            ]);

            return $replacement;
        });
    }

    public function issuePending(Certificate $certificate, User $actor, ?string $ipAddress = null): Certificate
    {
        return DB::transaction(function () use ($certificate, $actor, $ipAddress): Certificate {
            $lockedCertificate = Certificate::query()->lockForUpdate()->findOrFail($certificate->id);

            if ($lockedCertificate->status !== CertificateStatus::PENDING->value) {
                throw ValidationException::withMessages([
                    'certificate' => 'Only a pending certificate can be issued.',
                ]);
            }

            $record = OwnershipRecord::query()
                ->with([
                    'application.shareholderProfile.user',
                    'application.department',
                    'application.shareholderLevel',
                    'ownershipApproval',
                ])
                ->lockForUpdate()
                ->findOrFail($lockedCertificate->ownership_record_id);
            $this->assertApprovedOwnership($record);

            $application = $record->application;
            $payment = $application->paymentTransactions()
                ->whereIn('status', ['successful', 'confirmed'])
                ->where('reconciliation_status', 'reconciled')
                ->where('amount_kobo', $application->amount_kobo)
                ->where('currency', $application->currency)
                ->whereNotNull('confirmed_at')
                ->whereNotNull('verified_at')
                ->lockForUpdate()
                ->get()
                ->first(fn (PaymentTransaction $transaction): bool => $this->paymentEvidence->isVerifiedFor(
                    $transaction,
                    $application,
                    requireAdministratorApproval: true,
                ));

            if ($payment === null) {
                throw ValidationException::withMessages([
                    'payment' => 'The verified and administrator-approved payment is no longer eligible for certificate issuance.',
                ]);
            }

            $branding = $this->branding();
            $original = null;

            if ($lockedCertificate->replacement_of_certificate_id !== null) {
                $original = Certificate::query()
                    ->lockForUpdate()
                    ->findOrFail($lockedCertificate->replacement_of_certificate_id);

                if ($original->status !== CertificateStatus::ISSUED->value) {
                    throw ValidationException::withMessages([
                        'certificate' => 'The original certificate must still be issued before replacement.',
                    ]);
                }
            }

            $token = bin2hex(random_bytes(32));
            $verificationBase = rtrim((string) config('app.url'), '/');
            $verificationBaseParts = parse_url($verificationBase);

            if (! is_array($verificationBaseParts)
                || ! in_array($verificationBaseParts['scheme'] ?? null, ['http', 'https'], true)
                || empty($verificationBaseParts['host'])
                || app()->environment('production') && in_array(strtolower($verificationBaseParts['host']), ['localhost', '127.0.0.1'], true)) {
                throw new CertificateBrandingUnavailableException('Set APP_URL to the public certificate-verification address before issuing certificates.');
            }

            $verificationUrl = $verificationBase.route('certificates.verify', ['token' => $token], false);
            $qrCode = (new QRCode)->render($verificationUrl);

            if (! is_string($qrCode) || ! str_starts_with($qrCode, 'data:image/svg+xml;base64,')) {
                throw new RuntimeException('The QR code generator did not return the expected SVG data URI.');
            }

            $issuedAt = now();
            $lockedCertificate->setAttribute('issued_at', $issuedAt);
            $pdf = Pdf::loadView('certificates.pdf', [
                'certificate' => $lockedCertificate,
                'ownershipRecord' => $record,
                'application' => $application,
                'payment' => $payment,
                'contributionAmount' => $this->formatKobo($payment->amount_kobo),
                'companyName' => $branding['company_name'],
                'logoDataUri' => $branding['logo_data_uri'],
                'signatureDataUri' => $branding['signature_data_uri'],
                'signatoryName' => $branding['signatory_name'],
                'verificationUrl' => $verificationUrl,
                'qrCodeDataUri' => $qrCode,
            ])
                ->setPaper('a4', 'landscape')
                ->setOption('isRemoteEnabled', false)
                ->setOption('isPhpEnabled', false)
                ->output();

            $path = 'certificates/'.$lockedCertificate->certificate_number.'.pdf';

            if (! Storage::disk(config('certificates.storage_disk'))->put($path, $pdf)) {
                throw new RuntimeException('The private certificate document could not be stored.');
            }

            $wasReplacement = $lockedCertificate->replacement_of_certificate_id !== null;
            $lockedCertificate->update([
                'verification_token_hash' => hash('sha256', $token),
                'document_path' => $path,
                'status' => CertificateStatus::ISSUED->value,
                'issued_by' => $actor->id,
                'issued_at' => $issuedAt,
            ]);
            $lockedCertificate->statusHistory()->create([
                'changed_by' => $actor->id,
                'from_status' => CertificateStatus::PENDING->value,
                'to_status' => CertificateStatus::ISSUED->value,
                'reason' => $lockedCertificate->replacement_reason
                    ?? 'Issued after ownership approval and payment review.',
                'changed_at' => $issuedAt,
            ]);

            if ($wasReplacement) {
                $original->update(['status' => CertificateStatus::REPLACED->value]);
                $original->statusHistory()->create([
                    'changed_by' => $actor->id,
                    'from_status' => CertificateStatus::ISSUED->value,
                    'to_status' => CertificateStatus::REPLACED->value,
                    'reason' => $lockedCertificate->replacement_reason,
                    'changed_at' => $issuedAt,
                ]);
            }

            AuditLog::create([
                'actor_id' => $actor->id,
                'event' => $wasReplacement ? 'certificate.replaced' : 'certificate.issued',
                'auditable_type' => Certificate::class,
                'auditable_id' => $lockedCertificate->id,
                'metadata' => [
                    'certificate_number' => $lockedCertificate->certificate_number,
                    'ownership_record_id' => $record->id,
                    'replacement_of_certificate_id' => $lockedCertificate->replacement_of_certificate_id,
                ],
                'ip_address' => $ipAddress,
                'occurred_at' => $issuedAt,
            ]);

            $application->loadMissing('shareholderProfile.user');
            app(ShareholderNotificationDelivery::class)->notify(
                $application->shareholderProfile->user,
                $wasReplacement ? 'Certificate replaced' : 'Certificate issued',
                $wasReplacement
                    ? 'A replacement digital certificate is available in your account.'
                    : 'Your approved digital certificate is available in your account.',
                ['type' => 'certificate', 'id' => $lockedCertificate->id],
            );

            return $lockedCertificate->refresh();
        });
    }

    public function revoke(Certificate $certificate, User $actor, string $reason, ?string $ipAddress = null): Certificate
    {
        return $this->changeIssuedStatus(
            $certificate,
            CertificateStatus::REVOKED,
            $actor,
            $reason,
            $ipAddress,
        );
    }

    public function expire(Certificate $certificate, User $actor, string $reason, ?string $ipAddress = null): Certificate
    {
        return $this->changeIssuedStatus(
            $certificate,
            CertificateStatus::EXPIRED,
            $actor,
            $reason,
            $ipAddress,
        );
    }

    private function changeIssuedStatus(
        Certificate $certificate,
        CertificateStatus $status,
        User $actor,
        string $reason,
        ?string $ipAddress,
    ): Certificate {
        if (trim($reason) === '') {
            throw ValidationException::withMessages([
                'reason' => 'A reason is required for this certificate status change.',
            ]);
        }

        return DB::transaction(function () use ($certificate, $status, $actor, $reason, $ipAddress): Certificate {
            $locked = Certificate::query()->lockForUpdate()->findOrFail($certificate->id);

            if ($locked->status !== CertificateStatus::ISSUED->value) {
                throw ValidationException::withMessages([
                    'certificate' => 'Only an issued certificate can be revoked or expired.',
                ]);
            }

            $changedAt = now();
            $fromStatus = $locked->status;
            $locked->update([
                'status' => $status->value,
                'revoked_at' => $status === CertificateStatus::REVOKED ? $changedAt : null,
            ]);
            $locked->statusHistory()->create([
                'changed_by' => $actor->id,
                'from_status' => $fromStatus,
                'to_status' => $status->value,
                'reason' => trim($reason),
                'changed_at' => $changedAt,
            ]);
            AuditLog::create([
                'actor_id' => $actor->id,
                'event' => 'certificate.'.$status->value,
                'auditable_type' => Certificate::class,
                'auditable_id' => $locked->id,
                'metadata' => ['certificate_number' => $locked->certificate_number, 'reason' => trim($reason)],
                'ip_address' => $ipAddress,
                'occurred_at' => $changedAt,
            ]);

            if ($status === CertificateStatus::REVOKED) {
                $locked->loadMissing('ownershipRecord.application.shareholderProfile.user');
                app(ShareholderNotificationDelivery::class)->notify(
                    $locked->ownershipRecord->application->shareholderProfile->user,
                    'Certificate status changed',
                    'A certificate linked to your account is no longer valid. Sign in to review its status.',
                    ['type' => 'certificate', 'id' => $locked->id],
                );
            }

            return $locked->refresh();
        });
    }

    private function assertApprovedOwnership(OwnershipRecord $record): void
    {
        $application = $record->application;
        $approval = $record->ownershipApproval;

        if ($record->status !== 'approved'
            || $application?->status !== 'ownership_approved'
            || $approval?->decision !== 'approved'
            || $approval?->allocation_rule_version_snapshot === null
            || $approval?->required_approvals_snapshot === null
            || $approval?->allocation_rule_id !== $application?->allocation_rule_id
            || $record->ownership_units !== $approval?->ownership_units
            || $record->ownership_percentage !== $approval?->ownership_percentage
            || $record->contribution_amount_kobo !== $application?->amount_kobo
            || $record->ownership_units === null && $record->ownership_percentage === null
            || $this->approvedReviewerCount($application, $approval) < $approval->required_approvals_snapshot) {
            throw ValidationException::withMessages([
                'ownership' => 'Certificates can be issued only for a fully approved ownership record with an approved allocation.',
            ]);
        }
    }

    private function approvedReviewerCount(
        ShareholderApplication $application,
        OwnershipApproval $approval,
    ): int {
        $query = $application->ownershipApprovals()
            ->where('decision', 'approved')
            ->whereNotNull('reviewed_by')
            ->where('allocation_rule_id', $approval->allocation_rule_id)
            ->where('allocation_rule_version_snapshot', $approval->allocation_rule_version_snapshot)
            ->where('allocation_rule_data_sha256_snapshot', $approval->allocation_rule_data_sha256_snapshot)
            ->where('required_approvals_snapshot', $approval->required_approvals_snapshot);

        foreach ([
            'ownership_units' => $approval->ownership_units,
            'ownership_percentage' => $approval->ownership_percentage,
        ] as $column => $value) {
            $value === null ? $query->whereNull($column) : $query->where($column, $value);
        }

        return $query->distinct('reviewed_by')->count('reviewed_by');
    }

    private function branding(): array
    {
        $companyName = trim((string) config('certificates.company_name'));

        if ($companyName === '') {
            throw new CertificateBrandingUnavailableException('The approved company name is not configured for certificate issuance.');
        }

        $logoDataUri = $this->imageDataUri(config('certificates.logo_path'), true);
        $signatureDataUri = $this->imageDataUri(config('certificates.signature_path'), false);
        $signatoryName = trim((string) config('certificates.signatory_name'));

        return [
            'company_name' => $companyName,
            'logo_data_uri' => $logoDataUri,
            'signature_data_uri' => $signatureDataUri,
            'signatory_name' => $signatureDataUri === null || $signatoryName === '' ? null : $signatoryName,
        ];
    }

    private function imageDataUri(?string $configuredPath, bool $required): ?string
    {
        if ($configuredPath === null || trim($configuredPath) === '') {
            if ($required) {
                throw new CertificateBrandingUnavailableException('An approved company logo must be configured before certificate issuance.');
            }

            return null;
        }

        $resolvedPath = realpath($configuredPath) ?: realpath(base_path($configuredPath));

        if ($resolvedPath === false || ! is_file($resolvedPath) || filesize($resolvedPath) > 2_000_000) {
            throw new CertificateBrandingUnavailableException('A configured certificate image is unavailable or exceeds the supported size.');
        }

        $mimeType = (new \finfo(FILEINFO_MIME_TYPE))->file($resolvedPath);

        if (! in_array($mimeType, ['image/png', 'image/jpeg', 'image/svg+xml'], true)) {
            throw new CertificateBrandingUnavailableException('Certificate images must be PNG, JPEG or SVG files.');
        }

        $contents = file_get_contents($resolvedPath);

        if ($contents === false) {
            throw new CertificateBrandingUnavailableException('A configured certificate image could not be read.');
        }

        return 'data:'.$mimeType.';base64,'.base64_encode($contents);
    }

    private function formatKobo(int $amountKobo): string
    {
        $wholeNaira = (string) intdiv($amountKobo, 100);
        $groupedNaira = preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', $wholeNaira);

        return 'NGN '.($groupedNaira ?? $wholeNaira).'.'.str_pad(
            (string) ($amountKobo % 100),
            2,
            '0',
            STR_PAD_LEFT,
        );
    }
}
