@extends('layouts.public')
@section('title', 'Choose a new password | WAKS SOLAR')
@section('content')
<x-auth-shell>
    <div class="auth-heading">
        <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#806840]">Account security</p>
        <h1 class="mt-4 font-display text-5xl">Choose a new password</h1>
    </div>
    <form method="POST" action="{{ route('password.store') }}" class="auth-form mt-7">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <label class="mb-2 block text-sm font-bold" for="email">Email address</label>
        <input class="form-control" id="email" name="email" type="email" value="{{ old('email', $request->email) }}" autocomplete="email" required>
        @error('email')<p class="mt-2 text-sm text-red-800" role="alert">{{ $message }}</p>@enderror
        <label class="mb-2 mt-5 block text-sm font-bold" for="password">New password</label>
        <input class="form-control" id="password" name="password" type="password" autocomplete="new-password" required>
        @error('password')<p class="mt-2 text-sm text-red-800" role="alert">{{ $message }}</p>@enderror
        <label class="mb-2 mt-5 block text-sm font-bold" for="password_confirmation">Confirm new password</label>
        <input class="form-control" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
        <button class="button button-primary mt-6 w-full" type="submit">Reset password</button>
    </form>
</x-auth-shell>
@endsection
