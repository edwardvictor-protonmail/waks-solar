<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use Illuminate\View\View;

class CertificateVerificationController extends Controller
{
    public function show(string $token): View
    {
        $certificate = Certificate::query()
            ->where('verification_token_hash', hash('sha256', $token))
            ->first();

        return view('certificates.verify', [
            'certificateNumber' => $certificate?->certificate_number,
            'certificateStatus' => $certificate?->status ?? 'invalid',
            'issuedAt' => $certificate?->issued_at,
            'isValid' => $certificate?->status === 'issued'
                && $certificate?->document_path !== null
                && $certificate?->ownershipRecord()->where('status', 'approved')->exists(),
        ]);
    }
}
