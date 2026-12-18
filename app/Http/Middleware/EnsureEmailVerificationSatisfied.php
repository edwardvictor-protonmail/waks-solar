<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureEmailVerificationSatisfied
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('auth.email_verification_required')) {
            return $next($request);
        }

        $user = $request->user();
        if (! $user || $user->hasVerifiedEmail()) {
            return $next($request);
        }

        return redirect()->route('verification.notice');
    }
}
