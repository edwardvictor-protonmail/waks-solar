<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\IdentityDocument;
use App\Models\IdentityVerification;
use App\Models\ShareholderProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class IdentityReviewController extends Controller
{
    public function index(): View
    {
        $verifications = IdentityVerification::query()
            ->with(['shareholderProfile.user', 'documents'])
            ->latest()
            ->paginate(20);

        return view('admin.identity-reviews.index', compact('verifications'));
    }

    public function review(Request $request, IdentityVerification $verification): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['approved', 'rejected', 'more_information_required'])],
            'identity_reference' => ['required_if:status,approved', 'nullable', 'string', 'max:120'],
            'review_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $verification, $validated): void {
            $verification = IdentityVerification::query()->lockForUpdate()->findOrFail($verification->id);
            $profile = ShareholderProfile::query()
                ->lockForUpdate()
                ->findOrFail($verification->shareholder_profile_id);
            $verifiedPersonKey = null;

            if ($verification->status === 'approved') {
                throw ValidationException::withMessages([
                    'status' => 'An approved identity review cannot be changed.',
                ]);
            }

            if ($validated['status'] === 'approved') {
                $verifiedPersonKey = hash_hmac(
                    'sha256',
                    mb_strtoupper(trim($validated['identity_reference'])),
                    (string) config('app.key'),
                );

                if (ShareholderProfile::query()
                    ->where('verified_person_key', $verifiedPersonKey)
                    ->whereKeyNot($profile->id)
                    ->exists()) {
                    throw ValidationException::withMessages([
                        'identity_reference' => 'This identity has already been verified on another account.',
                    ]);
                }
            }

            $previousStatus = $verification->status;
            $verification->update([
                'status' => $validated['status'],
                'reviewed_at' => now(),
                'reviewed_by' => $request->user()->id,
                'review_notes' => $validated['review_notes'] ?? null,
            ]);
            $verification->statusHistory()->create([
                'changed_by' => $request->user()->id,
                'from_status' => $previousStatus,
                'to_status' => $validated['status'],
                'notes' => $validated['review_notes'] ?? null,
                'changed_at' => now(),
            ]);

            $profile->update([
                'status' => match ($validated['status']) {
                    'approved' => 'verified',
                    'rejected' => 'rejected',
                    default => 'more_information_required',
                },
                'verified_person_key' => $verifiedPersonKey ?? $profile->verified_person_key,
            ]);
        });

        return back()->with('status', 'identity-review-saved');
    }

    public function download(IdentityDocument $document): StreamedResponse
    {
        abort_unless(Storage::disk($document->storage_disk)->exists($document->storage_path), 404);

        return Storage::disk($document->storage_disk)->download(
            $document->storage_path,
            $document->original_name ?? basename($document->storage_path),
        );
    }
}
