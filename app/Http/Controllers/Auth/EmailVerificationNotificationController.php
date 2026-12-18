<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use App\Services\ShareholderNotificationDelivery;

class EmailVerificationNotificationController extends Controller
{
    public function store(Request $request, ShareholderNotificationDelivery $notifications): RedirectResponse
    {
        if (! config('auth.email_verification_required')) {
            return redirect()->route('profile.show')->with('status', 'email-verification-disabled');
        }
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('profile.show');
        }

        if (! $notifications->mailConfigured()) {
            return back()->with('status', 'verification-email-unavailable');
        }

        $request->user()->sendEmailVerificationNotification();

        return back()->with('status', 'verification-link-requested');
    }
}
