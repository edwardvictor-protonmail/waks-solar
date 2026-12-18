@extends('layouts.public')
@section('title', $mode.' | WAKS SOLAR')
@section('content')
<section class="py-16 lg:py-24">
    <div class="container-wide max-w-2xl">
        <x-card>
            <p class="text-xs font-bold uppercase tracking-[0.18em] text-[#806840]">Account access</p>
            <h1 class="mt-4 font-display text-5xl">{{ $mode }}</h1>
            <x-alert title="Feature not available" class="mt-6">This account feature is not enabled in the public website phase. No registration or sign-in data is collected here.</x-alert>
        </x-card>
    </div>
</section>
@endsection
