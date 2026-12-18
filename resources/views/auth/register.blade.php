@extends('layouts.public')

@section('title', 'Create shareholder account | WAKS SOLAR')

@section('content')
<x-auth-shell>
    <x-breadcrumb :items="[['label' => 'Home', 'url' => route('home')], ['label' => 'Register']]" />
    <div class="auth-heading mt-7">
        <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#806840]">Shareholder onboarding</p>
        <h1 class="mt-3 font-display text-5xl text-ink">Create your account</h1>
        <p class="mt-4 leading-7 text-stone">Registration creates an account for verification. It is not an ownership application or proof of ownership.</p>
    </div>

    <form method="POST" action="{{ route('register') }}" enctype="multipart/form-data" class="auth-form mt-8">
        @csrf
        <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label class="mb-2 block text-sm font-bold" for="name">Full name</label>
                    <input class="form-control" id="name" name="name" value="{{ old('name') }}" autocomplete="name" required>
                    @error('name')<p class="mt-2 text-sm text-red-800" role="alert">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="mb-2 block text-sm font-bold" for="phone_number">Phone number</label>
                    <input class="form-control" id="phone_number" name="phone_number" type="tel" value="{{ old('phone_number') }}" autocomplete="tel" placeholder="+234..." required>
                    @error('phone_number')<p class="mt-2 text-sm text-red-800" role="alert">{{ $message }}</p>@enderror
                </div>
                <div class="sm:col-span-2">
                    <label class="mb-2 block text-sm font-bold" for="email">Email address</label>
                    <input class="form-control" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required>
                    @error('email')<p class="mt-2 text-sm text-red-800" role="alert">{{ $message }}</p>@enderror
                </div>
                <div class="sm:col-span-2">
                    <label class="mb-2 block text-sm font-bold" for="residential_address">Residential address</label>
                    <textarea class="form-control min-h-28" id="residential_address" name="residential_address" autocomplete="street-address" required>{{ old('residential_address') }}</textarea>
                    @error('residential_address')<p class="mt-2 text-sm text-red-800" role="alert">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="mb-2 block text-sm font-bold" for="date_of_birth">Date of birth</label>
                    <input class="form-control" id="date_of_birth" name="date_of_birth" type="date" value="{{ old('date_of_birth') }}" autocomplete="bday" required>
                    @error('date_of_birth')<p class="mt-2 text-sm text-red-800" role="alert">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="mb-2 block text-sm font-bold" for="profile_photo">Profile photograph</label>
                    <input class="form-control" id="profile_photo" name="profile_photo" type="file" accept="image/jpeg,image/png,image/webp" required>
                    <p class="mt-2 text-xs text-stone">JPG, PNG or WebP; maximum 2 MB. Stored privately.</p>
                    @error('profile_photo')<p class="mt-2 text-sm text-red-800" role="alert">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="mb-2 block text-sm font-bold" for="password">Password</label>
                    <input class="form-control" id="password" name="password" type="password" autocomplete="new-password" required>
                    <p class="mt-2 text-xs text-stone">At least 12 characters with upper/lowercase letters and a number.</p>
                    @error('password')<p class="mt-2 text-sm text-red-800" role="alert">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="mb-2 block text-sm font-bold" for="password_confirmation">Confirm password</label>
                    <input class="form-control" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
                </div>
                <div>
                    <label class="mb-2 block text-sm font-bold" for="transaction_pin">Transaction PIN</label>
                    <input class="form-control" id="transaction_pin" name="transaction_pin" type="password" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="off" required>
                    <p class="mt-2 text-xs text-stone">Six digits. It will be hashed and cannot be recovered.</p>
                    @error('transaction_pin')<p class="mt-2 text-sm text-red-800" role="alert">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="mb-2 block text-sm font-bold" for="transaction_pin_confirmation">Confirm transaction PIN</label>
                    <input class="form-control" id="transaction_pin_confirmation" name="transaction_pin_confirmation" type="password" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="off" required>
                </div>
        </div>
        <button type="submit" class="button button-primary mt-8 w-full sm:w-auto">Create account</button>
        <p class="mt-6 text-sm text-stone">Already registered? <a class="font-bold text-ink underline" href="{{ route('login') }}">Sign in</a></p>
    </form>
</x-auth-shell>
@endsection
