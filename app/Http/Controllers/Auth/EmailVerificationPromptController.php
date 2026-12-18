<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmailVerificationPromptController extends Controller
{
    public function __invoke(Request $request): RedirectResponse|View
    {
        if (! config('auth.email_verification_required')) {
            return redirect()->route('profile.show');
        }

        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('profile.show');
        }

        return view('auth.verify-email');
    }
}
