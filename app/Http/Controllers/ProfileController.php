<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use App\Services\ShareholderNotificationDelivery;
use App\Services\FaceVerification\FaceVerificationService;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ProfileController extends Controller
{
    public function show(Request $request, FaceVerificationService $faceVerification): View
    {
        $profile = $request->user()->shareholderProfile()->firstOrFail();
        $identityStatus = $profile->identityVerifications()->latest('id')->value('status') ?? 'not_started';
        $faceVerificationStatus = $faceVerification->status($profile);
        $faceVerificationProvider = $faceVerification->providerName();
        $faceVerificationConfigured = $faceVerification->isConfigured();

        return view('profile.show', compact(
            'profile',
            'identityStatus',
            'faceVerificationStatus',
            'faceVerificationProvider',
            'faceVerificationConfigured',
        ));
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $profile = $user->shareholderProfile()->firstOrFail();
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'email' => ['required', 'email:rfc', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'residential_address' => ['required', 'string', 'max:2000'],
            'date_of_birth' => ['required', 'date', 'before:today'],
            'profile_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $emailChanged = mb_strtolower($user->email) !== mb_strtolower($validated['email']);
        $photoPath = null;
        if ($request->hasFile('profile_photo')) {
            $photoPath = $request->file('profile_photo')->store('profile-photos', 'private');

            if (! is_string($photoPath)) {
                throw new RuntimeException('The profile photograph could not be stored securely.');
            }
        }

        try {
            DB::transaction(function () use ($user, $profile, $validated, $emailChanged, $photoPath): void {
                $user->name = $validated['name'];
                $user->email = mb_strtolower($validated['email']);

                if ($emailChanged) {
                    $user->email_verified_at = config('auth.email_verification_required') ? null : $user->email_verified_at;
                }

                $user->save();
                $profile->update([
                    'residential_address' => $validated['residential_address'],
                    'date_of_birth' => $validated['date_of_birth'],
                    'profile_photo_path' => $photoPath ?? $profile->profile_photo_path,
                ]);
            });
        } catch (Throwable $exception) {
            if ($photoPath !== null) {
                Storage::disk('private')->delete($photoPath);
            }

            throw $exception;
        }

        if ($emailChanged) {
            if (! config('auth.email_verification_required')) {
                return redirect()->route('profile.show')->with('status', 'profile-updated');
            }

            $notifications = app(ShareholderNotificationDelivery::class);
            $notifications->notify(
                $user,
                'Email address changed',
                'The email address associated with your account was changed.',
                ['type' => 'profile'],
            );
            if ($notifications->mailConfigured()) {
                $user->sendEmailVerificationNotification();

                return redirect()->route('verification.notice')->with('status', 'email-changed');
            }

            return redirect()->route('verification.notice')->with('status', 'email-changed-email-unavailable');
        }

        return redirect()->route('profile.show')->with('status', 'profile-updated');
    }

    public function changePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(12)->letters()->mixedCase()->numbers()],
        ]);

        $request->user()->update(['password' => $validated['password']]);
        $request->session()->regenerate();
        app(ShareholderNotificationDelivery::class)->notify(
            $request->user(),
            'Password changed',
            'Your account password was changed. If you did not make this change, contact support.',
            ['type' => 'profile'],
        );

        return back()->with('status', 'password-updated');
    }

    public function changePin(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'current_pin' => ['required', 'digits:6'],
            'transaction_pin' => ['required', 'digits:6', 'confirmed'],
        ]);

        $profile = $request->user()->shareholderProfile()->firstOrFail();

        if (! $profile->transaction_pin_hash || ! Hash::check($validated['current_pin'], $profile->transaction_pin_hash)) {
            return back()->withErrors(['current_pin' => 'The current transaction PIN is incorrect.']);
        }

        $profile->forceFill([
            'transaction_pin_hash' => Hash::make($validated['transaction_pin']),
        ])->save();
        app(ShareholderNotificationDelivery::class)->notify(
            $request->user(),
            'Transaction PIN changed',
            'Your transaction PIN was changed. If you did not make this change, contact support.',
            ['type' => 'profile'],
        );

        return back()->with('status', 'pin-updated');
    }

    public function photo(Request $request): StreamedResponse
    {
        $profile = $request->user()->shareholderProfile()->firstOrFail();
        abort_unless($profile->profile_photo_path, 404);
        abort_unless(Storage::disk('private')->exists($profile->profile_photo_path), 404);

        return Storage::disk('private')->response($profile->profile_photo_path);
    }
}
