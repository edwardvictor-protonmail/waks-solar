<?php

namespace App\Http\Controllers;

use App\Exceptions\PhoneOtpUnavailableException;
use App\Models\ShareholderProfile;
use App\Services\PhoneOtp\PhoneOtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PhoneOtpController extends Controller
{
    public function create(Request $request): View
    {
        $profile = $request->user()->shareholderProfile;

        return view('profile.phone-verification', [
            'profile' => $profile,
            'developmentCode' => null,
        ]);
    }

    public function send(Request $request, PhoneOtpService $service): View|RedirectResponse
    {
        /** @var ShareholderProfile $profile */
        $profile = $request->user()->shareholderProfile;
        $phoneNumber = preg_replace('/[\s().-]/', '', (string) $request->input('phone_number', $profile->phone_number));

        if (preg_match('/^0\d{10}$/', $phoneNumber)) {
            $phoneNumber = '+234'.substr($phoneNumber, 1);
        }

        $request->merge(['phone_number' => $phoneNumber]);
        $request->validate([
            'phone_number' => [
                'required',
                'string',
                'regex:/^\+?[1-9]\d{7,14}$/',
                Rule::unique('shareholder_profiles', 'phone_number')->ignore($profile->id),
            ],
        ]);

        try {
            $issued = $service->issue($profile, $phoneNumber);
        } catch (PhoneOtpUnavailableException $exception) {
            return back()->withErrors(['phone_number' => $exception->getMessage()]);
        }

        return view('profile.phone-verification', [
            'profile' => $profile,
            'developmentCode' => $issued['development_code'],
        ])->with('status', 'phone-code-requested');
    }

    public function verify(Request $request, PhoneOtpService $service): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
        ]);

        if (! $service->verify($request->user()->shareholderProfile, $validated['code'])) {
            return back()->withErrors(['code' => 'The verification code is incorrect.']);
        }

        return redirect()->route('profile.show')->with('status', 'phone-verified');
    }
}
