@extends('layouts.public')
@section('title', 'Verify your email | WAKS SOLAR')
@section('content')
<x-auth-shell>
    <div class="auth-heading">
            <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#806840]">Account verification</p>
            <h1 class="mt-4 font-display text-4xl">Verify your email address</h1>
            <p class="mt-5 leading-7 text-stone">Account features remain limited until your email address is verified. Request a verification message below.</p>
            @if(session('status') === 'verification-link-requested')
                <x-alert class="mt-6">A verification request was processed. Email delivery depends on the mail provider configured for this application.</x-alert>
            @elseif(session('status') === 'verification-email-unavailable')
                <x-alert class="mt-6">No verification email was sent because a mail provider is not configured. Contact support for assistance.</x-alert>
            @elseif(session('status') === 'email-changed')
                <x-alert class="mt-6">Your email was changed. Verify the new address before continuing.</x-alert>
            @elseif(session('status') === 'email-changed-email-unavailable')
                <x-alert class="mt-6">Your email was changed, but no verification email was sent because a mail provider is not configured. Contact support for assistance.</x-alert>
            @endif
            <form method="POST" action="{{ route('verification.send') }}" class="mt-7">
                @csrf
                <button class="button button-primary" type="submit">Request verification email</button>
            </form>
    </div>
</x-auth-shell>
@endsection
