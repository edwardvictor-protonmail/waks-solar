<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CertificateDownloadController extends Controller
{
    public function __invoke(Request $request, Certificate $certificate): StreamedResponse
    {
        $profile = $request->user()->shareholderProfile()->firstOrFail();
        $certificate = Certificate::query()
            ->whereKey($certificate->id)
            ->whereHas('ownershipRecord', fn ($query) => $query
                ->where('shareholder_profile_id', $profile->id)
                ->where('status', 'approved'))
            ->firstOrFail();

        abort_unless(
            $certificate->status === 'issued'
                && $certificate->document_path !== null
                && Storage::disk(config('certificates.storage_disk'))->exists($certificate->document_path),
            404,
        );

        return Storage::disk(config('certificates.storage_disk'))->download(
            $certificate->document_path,
            $certificate->certificate_number.'.pdf',
        );
    }
}
