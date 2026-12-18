@extends('layouts.public')

@section('title', 'Certificate verification | WAKS SOLAR')
@section('description', 'Verify the current status of a WAKS SOLAR digital certificate.')

@section('content')
<section class="min-h-[65vh] py-16 lg:py-24">
    <div class="container-wide max-w-3xl">
        <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#806840]">Public record check</p>
        <h1 class="mt-4 font-display text-5xl">Certificate verification</h1>
        @if($isValid)
            <x-alert class="mt-8" title="Certificate status: issued">
                This certificate is recorded as issued and its ownership record is approved.
            </x-alert>
        @else
            <x-alert class="mt-8" title="Certificate status: {{ \Illuminate\Support\Str::headline($certificateStatus) }}">
                @if($certificateStatus === 'invalid')
                    This verification code does not match a certificate record.
                @elseif($certificateStatus === 'revoked')
                    This certificate has been revoked and is no longer valid.
                @elseif($certificateStatus === 'replaced')
                    This certificate has been replaced by a newer certificate record.
                @elseif($certificateStatus === 'expired')
                    This certificate has expired and is no longer valid.
                @else
                    This certificate is not currently valid. Contact the company for assistance.
                @endif
            </x-alert>
        @endif
        @if($certificateNumber)
            <dl class="mt-8 border-y border-warm-border py-5">
                <div class="flex flex-wrap justify-between gap-2">
                    <dt class="text-sm text-stone">Certificate number</dt>
                    <dd class="font-semibold">{{ $certificateNumber }}</dd>
                </div>
                @if($issuedAt)
                    <div class="mt-3 flex flex-wrap justify-between gap-2">
                        <dt class="text-sm text-stone">Date issued</dt>
                        <dd class="font-semibold">{{ $issuedAt->format('j F Y') }}</dd>
                    </div>
                @endif
            </dl>
        @endif
        <p class="mt-6 text-sm leading-6 text-stone">This public page does not display a shareholder name, shareholder ID, contribution amount or other private account information.</p>
    </div>
</section>
@endsection
