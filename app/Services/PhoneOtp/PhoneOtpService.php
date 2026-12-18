<?php

namespace App\Services\PhoneOtp;

use App\Contracts\PhoneOtpProvider;
use App\Exceptions\PhoneOtpUnavailableException;
use App\Models\PhoneOtpChallenge;
use App\Models\ShareholderProfile;
use App\Services\ShareholderNotificationDelivery;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class PhoneOtpService
{
    public function __construct(private readonly PhoneOtpProvider $provider) {}

    /**
     * @return array{challenge: PhoneOtpChallenge, development_code: ?string}
     */
    public function issue(ShareholderProfile $profile, ?string $phoneNumber = null): array
    {
        $key = 'phone-otp-send:'.$profile->id;
        $phoneNumber ??= $profile->phone_number;

        if (RateLimiter::tooManyAttempts($key, 3)) {
            throw ValidationException::withMessages([
                'phone_number' => 'Too many verification requests. Please try again later.',
            ]);
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $developmentCode = $this->provider->send($phoneNumber, $code);

        if ($developmentCode !== null && $this->provider->name() !== 'development_fake') {
            throw new PhoneOtpUnavailableException('A production phone provider must not return an OTP code.');
        }

        RateLimiter::hit($key, 600);

        $challenge = DB::transaction(function () use ($profile, $phoneNumber, $code): PhoneOtpChallenge {
            $profile->phoneOtpChallenges()
                ->whereNull('consumed_at')
                ->update(['consumed_at' => now()]);

            return $profile->phoneOtpChallenges()->create([
                'phone_number' => $phoneNumber,
                'code_hash' => Hash::make($code),
                'provider' => $this->provider->name(),
                'expires_at' => now()->addMinutes(10),
            ]);
        });

        return ['challenge' => $challenge, 'development_code' => $developmentCode];
    }

    public function verify(ShareholderProfile $profile, string $code): bool
    {
        $key = 'phone-otp-verify:'.$profile->id;

        if (RateLimiter::tooManyAttempts($key, 8)) {
            throw ValidationException::withMessages([
                'code' => 'Too many verification attempts. Please request a new code later.',
            ]);
        }

        RateLimiter::hit($key, 600);

        $verified = DB::transaction(function () use ($profile, $code): bool {
            $challenge = $profile->phoneOtpChallenges()
                ->whereNull('consumed_at')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (! $challenge || $challenge->expires_at->isPast() || $challenge->attempts >= $challenge->max_attempts) {
                if ($challenge && $challenge->expires_at->isPast()) {
                    $challenge->update(['consumed_at' => now()]);
                }

                throw ValidationException::withMessages([
                    'code' => 'This verification code has expired or is no longer valid. Request a new code.',
                ]);
            }

            if (! Hash::check($code, $challenge->code_hash)) {
                $attempts = $challenge->attempts + 1;
                $challenge->update([
                    'attempts' => $attempts,
                    'consumed_at' => $attempts >= $challenge->max_attempts ? now() : null,
                ]);

                return false;
            }

            $challenge->update(['consumed_at' => now()]);
            $profile->forceFill([
                'phone_number' => $challenge->phone_number,
                'phone_verified_at' => now(),
            ])->save();
            RateLimiter::clear('phone-otp-verify:'.$profile->id);

            return true;
        });

        if ($verified) {
            $profile->loadMissing('user');
            app(ShareholderNotificationDelivery::class)->notify(
                $profile->user,
                'Phone number verified',
                'Your phone number verification is complete.',
                ['type' => 'profile'],
            );
        }

        return $verified;
    }
}
