@extends('layouts.shareholder')
@section('title', 'Verify phone | WAKS SOLAR')
@section('content')
<section class="py-16">
    <div class="container-wide max-w-2xl">
        <x-breadcrumb :items="[['label' => 'My profile', 'url' => route('profile.show')], ['label' => 'Phone verification']]" />
        <x-card class="mt-8">
            <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#806840]">Phone verification</p>
            <h1 class="mt-4 font-display text-4xl">Verify your phone number</h1>
            <p class="mt-4 leading-7 text-stone">Number on file: <strong>{{ $profile->phone_number }}</strong>. Verification codes expire after ten minutes and can only be used once.</p>
            @if(session('status') === 'phone-code-requested')
                <x-alert class="mt-6">
                    @if($developmentCode)
                        Development simulation only. No SMS was sent. Enter this one-time code now: <strong class="tracking-[0.2em]">{{ $developmentCode }}</strong>
                    @else
                        The provider accepted the request. Delivery is not confirmed by this page.
                    @endif
                </x-alert>
            @endif
            @error('phone_number')<p class="mt-4 text-sm text-red-800" role="alert">{{ $message }}</p>@enderror
            <form method="POST" action="{{ route('profile.phone.send') }}" class="mt-6">
                @csrf
                <label class="mb-2 block text-sm font-bold" for="phone_number">Phone number to verify</label>
                <input class="form-control max-w-md" id="phone_number" name="phone_number" type="tel" value="{{ old('phone_number', $profile->phone_number) }}" autocomplete="tel" required>
                <button class="button button-secondary" type="submit">Request verification code</button>
            </form>
            <form method="POST" action="{{ route('profile.phone.verify') }}" class="mt-8 border-t border-warm-border pt-6">
                @csrf
                <label class="mb-2 block text-sm font-bold" for="code">Six-digit code</label>
                <input class="form-control max-w-xs" id="code" name="code" type="password" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required>
                @error('code')<p class="mt-2 text-sm text-red-800" role="alert">{{ $message }}</p>@enderror
                <button class="button button-primary mt-5" type="submit">Verify phone number</button>
            </form>
        </x-card>
    </div>
</section>
@endsection
