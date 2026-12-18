<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'identifier' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ];
    }

    public function authenticate(): void
    {
        $key = $this->throttleKey();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'identifier' => 'Too many sign-in attempts. Please try again in '.RateLimiter::availableIn($key).' seconds.',
            ]);
        }

        $identifier = trim((string) $this->input('identifier'));
        $phone = preg_replace('/[\s().-]/', '', $identifier);

        if (preg_match('/^0\d{10}$/', $phone)) {
            $phone = '+234'.substr($phone, 1);
        }

        $user = User::query()
            ->where('email', mb_strtolower($identifier))
            ->orWhereHas('shareholderProfile', fn ($query) => $query->where('phone_number', $phone))
            ->first();

        if (! $user || ! Hash::check((string) $this->input('password'), $user->password)) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages([
                'identifier' => trans('auth.failed'),
            ]);
        }

        if ($user->shareholderProfile?->status === 'suspended') {
            throw ValidationException::withMessages([
                'identifier' => 'This account is restricted. Contact WAKS SOLAR support for assistance.',
            ]);
        }

        RateLimiter::clear($key);
        Auth::login($user, $this->boolean('remember'));
    }

    private function throttleKey(): string
    {
        return Str::transliterate(mb_strtolower((string) $this->input('identifier')).'|'.$this->ip());
    }
}
