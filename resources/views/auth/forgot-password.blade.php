@extends('layouts.public')
@section('title', 'Reset password | WAKS SOLAR')
@section('content')
<x-auth-shell>
    <div class="auth-heading">
        <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#806840]">Account security</p>
        <h1 class="mt-4 font-display text-5xl">Reset your password</h1>
        <p class="mt-4 leading-7 text-stone">Enter your verified account email. If an account matches, instructions will be sent through the configured mail channel.</p>
    </div>
    @if(session('status'))<x-alert class="mt-6">{{ session('status') }}</x-alert>@endif
    <form method="POST" action="{{ route('password.email') }}" class="auth-form mt-7">
        @csrf
        <label class="mb-2 block text-sm font-bold" for="email">Email address</label>
        <input class="form-control" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required>
        @error('email')<p class="mt-2 text-sm text-red-800" role="alert">{{ $message }}</p>@enderror
        <button class="button button-primary mt-6 w-full" type="submit">Request reset link</button>
    </form>
</x-auth-shell>
@endsection
