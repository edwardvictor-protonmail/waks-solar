@extends('layouts.public')

@section('title', 'Sign in | WAKS SOLAR')

@section('content')
<x-auth-shell>
    <div class="auth-heading">
        <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#806840]">Shareholder access</p>
        <h1 class="mt-4 font-display text-5xl">Sign in</h1>
    </div>
    <form method="POST" action="{{ route('login') }}" class="auth-form mt-8">
        @csrf
        <label class="mb-2 block text-sm font-bold" for="identifier">Email or phone number</label>
        <input class="form-control" id="identifier" name="identifier" value="{{ old('identifier') }}" autocomplete="username" required autofocus>
        @error('identifier')<p class="mt-2 text-sm text-red-800" role="alert">{{ $message }}</p>@enderror
        <label class="mb-2 mt-5 block text-sm font-bold" for="password">Password</label>
        <input class="form-control" id="password" name="password" type="password" autocomplete="current-password" required>
        <label class="mt-5 inline-flex items-center gap-3 text-sm">
            <input type="checkbox" name="remember" value="1" class="h-4 w-4 accent-[#B9975B]">
            Remember me on this device
        </label>
        <button type="submit" class="button button-primary mt-7 w-full">Sign in</button>
        <p class="mt-5 text-sm"><a class="font-bold underline" href="{{ route('password.request') }}">Forgot your password?</a></p>
        <p class="mt-6 text-sm text-stone">New to WAKS SOLAR? <a class="font-bold text-ink underline" href="{{ route('register') }}">Create an account</a></p>
    </form>
    @if(session('status'))<p class="mt-4 text-sm text-stone" role="status">{{ session('status') }}</p>@endif
</x-auth-shell>
@endsection
