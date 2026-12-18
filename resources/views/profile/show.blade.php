@extends('layouts.shareholder')
@section('title', 'My account | WAKS SOLAR')
@section('content')
<section class="py-12 lg:py-16">
    <div class="container-wide">
        <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#806840]">Shareholder account</p>
        <h1 class="mt-4 font-display text-5xl">My profile</h1>
        @if(session('status'))
            <x-alert class="mt-6">
                {{ match(session('status')) {
                    'profile-updated' => 'Your profile was updated.',
                    'password-updated' => 'Your password was changed.',
                    'pin-updated' => 'Your transaction PIN was changed.',
                    'phone-verified' => 'Your phone number is verified.',
                    'email-verified' => 'Your email address is verified.',
                    default => 'Your account security settings were updated.',
                } }}
            </x-alert>
        @endif
        <div class="mt-8 grid gap-8 lg:grid-cols-[.8fr_1.2fr]">
            <aside class="space-y-6">
                <x-card>
                    <div class="flex items-start gap-5">
                        <img src="{{ route('profile.photo') }}" alt="Your profile photograph" class="h-20 w-20 border border-warm-border object-cover">
                        <div>
                            <h2 class="font-display text-2xl">{{ $profile->user->name }}</h2>
                            <p class="mt-1 text-sm text-stone">{{ $profile->shareholder_number }}</p>
                            <x-status-badge variant="{{ $profile->status === 'verified' ? 'gold' : 'neutral' }}" class="mt-3">{{ str_replace('_', ' ', $profile->status) }}</x-status-badge>
                        </div>
                    </div>
                    <dl class="mt-6 divide-y divide-warm-border text-sm">
                        <div class="flex justify-between gap-4 py-3"><dt class="text-stone">Email verification</dt><dd class="font-semibold">{{ !config('auth.email_verification_required') ? 'Disabled for preview' : ($profile->user->hasVerifiedEmail() ? 'Verified' : 'Pending') }}</dd></div>
                        <div class="flex justify-between gap-4 py-3"><dt class="text-stone">Phone verification</dt><dd class="font-semibold">{{ $profile->phone_verified_at ? 'Verified' : 'Pending' }}</dd></div>
                        <div class="flex justify-between gap-4 py-3"><dt class="text-stone">Identity review</dt><dd class="font-semibold">{{ str_replace('_', ' ', $identityStatus) }}</dd></div>
                        <div class="flex justify-between gap-4 py-3"><dt class="text-stone">Face verification</dt><dd class="font-semibold">{{ str_replace('_', ' ', $faceVerificationStatus) }}</dd></div>
                    </dl>
                    <div class="mt-5 flex flex-wrap gap-3">
                        @unless($profile->phone_verified_at)
                            <a class="button button-secondary" href="{{ route('profile.phone') }}">Verify phone</a>
                        @endunless
                        <a class="button button-secondary" href="{{ route('profile.identity') }}">Identity verification</a>
                    </div>
                </x-card>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="button button-quiet" type="submit">Sign out</button>
                </form>
            </aside>

            <div class="space-y-6">
                <x-card>
                    <h2 class="font-display text-3xl">Personal information</h2>
                    <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="mt-6 grid gap-5 sm:grid-cols-2">
                        @csrf
                        @method('PUT')
                        <div>
                            <label class="mb-2 block text-sm font-bold" for="name">Full name</label>
                            <input class="form-control" id="name" name="name" value="{{ old('name', $profile->user->name) }}" autocomplete="name" required>
                            @error('name')<p role="alert" class="mt-2 text-sm text-red-800">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="mb-2 block text-sm font-bold" for="email">Email</label>
                            <input class="form-control" id="email" name="email" type="email" value="{{ old('email', $profile->user->email) }}" autocomplete="email" required>
                            @error('email')<p role="alert" class="mt-2 text-sm text-red-800">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="mb-2 block text-sm font-bold" for="date_of_birth">Date of birth</label>
                            <input class="form-control" id="date_of_birth" name="date_of_birth" type="date" value="{{ old('date_of_birth', $profile->date_of_birth?->format('Y-m-d')) }}" required>
                            @error('date_of_birth')<p role="alert" class="mt-2 text-sm text-red-800">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="mb-2 block text-sm font-bold" for="profile_photo">Update photograph</label>
                            <input class="form-control" id="profile_photo" name="profile_photo" type="file" accept="image/jpeg,image/png,image/webp">
                            @error('profile_photo')<p role="alert" class="mt-2 text-sm text-red-800">{{ $message }}</p>@enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-2 block text-sm font-bold" for="residential_address">Residential address</label>
                            <textarea class="form-control min-h-24" id="residential_address" name="residential_address" required>{{ old('residential_address', $profile->residential_address) }}</textarea>
                            @error('residential_address')<p role="alert" class="mt-2 text-sm text-red-800">{{ $message }}</p>@enderror
                        </div>
                        <button class="button button-primary sm:col-span-2 sm:justify-self-start" type="submit">Save profile</button>
                    </form>
                </x-card>

                <x-card>
                    <h2 class="font-display text-3xl">Change password</h2>
                    <form method="POST" action="{{ route('profile.password') }}" class="mt-6 grid gap-5 sm:grid-cols-2">
                        @csrf
                        <div>
                            <label class="mb-2 block text-sm font-bold" for="current_password">Current password</label>
                            <input class="form-control" id="current_password" name="current_password" type="password" autocomplete="current-password" required>
                        </div>
                        <div>
                            <label class="mb-2 block text-sm font-bold" for="new_password">New password</label>
                            <input class="form-control" id="new_password" name="password" type="password" autocomplete="new-password" required>
                            @error('password')<p role="alert" class="mt-2 text-sm text-red-800">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="mb-2 block text-sm font-bold" for="new_password_confirmation">Confirm new password</label>
                            <input class="form-control" id="new_password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
                        </div>
                        <button class="button button-secondary sm:col-span-2 sm:justify-self-start" type="submit">Update password</button>
                    </form>
                </x-card>

                <x-card>
                    <h2 class="font-display text-3xl">Change transaction PIN</h2>
                    <p class="mt-3 text-sm leading-6 text-stone">Your PIN is stored as a one-way hash. It cannot be viewed or recovered.</p>
                    <form method="POST" action="{{ route('profile.pin') }}" class="mt-6 grid gap-5 sm:grid-cols-2">
                        @csrf
                        <div class="sm:col-span-2">
                            <label class="mb-2 block text-sm font-bold" for="pin_current_password">Confirm account password</label>
                            <input class="form-control" id="pin_current_password" name="current_password" type="password" autocomplete="current-password" required>
                        </div>
                        <div>
                            <label class="mb-2 block text-sm font-bold" for="current_pin">Current PIN</label>
                            <input class="form-control" id="current_pin" name="current_pin" type="password" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="off" required>
                            @error('current_pin')<p role="alert" class="mt-2 text-sm text-red-800">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="mb-2 block text-sm font-bold" for="new_pin">New PIN</label>
                            <input class="form-control" id="new_pin" name="transaction_pin" type="password" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="off" required>
                            @error('transaction_pin')<p role="alert" class="mt-2 text-sm text-red-800">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="mb-2 block text-sm font-bold" for="new_pin_confirmation">Confirm new PIN</label>
                            <input class="form-control" id="new_pin_confirmation" name="transaction_pin_confirmation" type="password" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="off" required>
                        </div>
                        <button class="button button-secondary sm:col-span-2 sm:justify-self-start" type="submit">Update transaction PIN</button>
                    </form>
                </x-card>
            </div>
        </div>
    </div>
</section>
@endsection
