<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\StoreShareholderRegistrationRequest;
use App\Models\User;
use App\Services\ShareholderNotificationDelivery;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class RegisteredUserController extends Controller
{
    public function create()
    {
        return view('auth.register');
    }

    public function store(StoreShareholderRegistrationRequest $request)
    {
        $data = $request->validated();
        $photoPath = $request->file('profile_photo')->store('profile-photos', 'private');

        if (! is_string($photoPath)) {
            throw new RuntimeException('The profile photograph could not be stored securely.');
        }

        try {
            $user = DB::transaction(function () use ($data, $photoPath): User {
                $user = User::create([
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'password' => $data['password'],
                ]);
                if (! config('auth.email_verification_required')) {
                    $user->forceFill(['email_verified_at' => now()])->save();
                }

                $user->shareholderProfile()->create([
                    'shareholder_number' => 'WS-'.Str::ulid(),
                    'phone_number' => $data['phone_number'],
                    'residential_address' => $data['residential_address'],
                    'date_of_birth' => $data['date_of_birth'],
                    'profile_photo_path' => $photoPath,
                    'transaction_pin_hash' => Hash::make($data['transaction_pin']),
                    'status' => 'pending',
                ]);

                return $user;
            });
        } catch (Throwable $exception) {
            Storage::disk('private')->delete($photoPath);

            throw $exception;
        }

        event(new Registered($user));
        app(ShareholderNotificationDelivery::class)->notify(
            $user,
            'Registration received',
            'Your shareholder account registration has been received.',
            ['type' => 'profile'],
        );
        Auth::login($user);

        return redirect()->route(
            config('auth.email_verification_required') ? 'verification.notice' : 'profile.show',
        );
    }
}
