<?php

namespace App\Http\Controllers;

use App\Models\ShareholderProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class IdentityVerificationController extends Controller
{
    public function create(Request $request): View
    {
        $profile = $request->user()->shareholderProfile()->firstOrFail();
        $verification = $profile->identityVerifications()->with('documents')->latest('id')->first();

        return view('profile.identity-verification', compact('profile', 'verification'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'consent' => ['accepted'],
            'documents' => ['required', 'array', 'min:1', 'max:5'],
            'documents.*' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        /** @var ShareholderProfile $profile */
        $profile = $request->user()->shareholderProfile()->firstOrFail();

        if ($profile->status === 'verified') {
            return back()->withErrors(['documents' => 'Your identity has already been approved.']);
        }

        if ($profile->identityVerifications()->where('status', 'pending')->exists()) {
            return back()->withErrors(['documents' => 'An identity review is already pending.']);
        }

        $storedPaths = [];
        $documents = [];
        try {
            foreach ($request->file('documents') as $file) {
                $path = $file->store('identity-documents/'.$profile->id, 'private');

                if (! is_string($path)) {
                    throw new RuntimeException('An identity document could not be stored in private storage.');
                }

                $storedPaths[] = $path;
                $checksum = hash_file('sha256', $file->getRealPath());

                if (! is_string($checksum)) {
                    throw new RuntimeException('An identity document could not be fingerprinted.');
                }

                $documents[] = [
                    'document_type' => $file->getClientOriginalExtension(),
                    'storage_disk' => 'private',
                    'storage_path' => $path,
                    'original_name' => basename(str_replace('\\', '/', $file->getClientOriginalName())),
                    'mime_type' => $file->getMimeType(),
                    'size_bytes' => $file->getSize(),
                    'checksum_sha256' => $checksum,
                ];
            }

            DB::transaction(function () use ($profile, $request, $documents): void {
                $lockedProfile = ShareholderProfile::query()
                    ->lockForUpdate()
                    ->findOrFail($profile->id);

                if ($lockedProfile->status === 'verified'
                    || $lockedProfile->identityVerifications()->where('status', 'pending')->exists()) {
                    throw ValidationException::withMessages([
                        'documents' => $lockedProfile->status === 'verified'
                            ? 'Your identity has already been approved.'
                            : 'An identity review is already pending.',
                    ]);
                }

                $verification = $lockedProfile->identityVerifications()->create([
                    'verification_type' => 'manual',
                    'status' => 'pending',
                    'consent_recorded_at' => now(),
                ]);
                $verification->statusHistory()->create([
                    'changed_by' => $request->user()->id,
                    'from_status' => null,
                    'to_status' => 'pending',
                    'changed_at' => now(),
                ]);

                foreach ($documents as $document) {
                    $verification->documents()->create($document);
                }
            });
        } catch (Throwable $exception) {
            Storage::disk('private')->delete($storedPaths);

            throw $exception;
        }

        return redirect()->route('profile.identity')->with('status', 'identity-submitted');
    }
}
