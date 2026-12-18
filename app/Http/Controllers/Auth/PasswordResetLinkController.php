<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use App\Services\ShareholderNotificationDelivery;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function store(Request $request, ShareholderNotificationDelivery $notifications): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email:rfc', 'max:255']]);

        if (! $notifications->mailConfigured()) {
            return back()->with('status', 'Password reset email delivery is unavailable because a mail provider is not configured. Contact support for assistance.');
        }

        Password::sendResetLink(['email' => mb_strtolower($request->string('email')->toString())]);

        return back()->with('status', 'If an account matches that email, password reset instructions will be sent when email delivery is configured.');
    }
}
