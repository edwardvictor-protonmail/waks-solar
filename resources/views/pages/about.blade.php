@extends('layouts.public')
@section('title', 'About | WAKS SOLAR')
@section('content')
<section class="border-b border-warm-border bg-ivory py-12 lg:py-16">
    <div class="container-wide">
        <x-breadcrumb :items="[['label' => 'Home', 'url' => route('home')], ['label' => 'About']]" />
        <x-section-heading eyebrow="Company information" title="About WAKS SOLAR" />
    </div>
</section>
<section class="py-14 lg:py-20">
    <div class="container-wide max-w-3xl">
        <x-card>
            <p class="leading-8 text-stone">WAKS SOLAR is a shareholder management platform for independent business departments.</p>
            <x-alert title="Official company details pending" class="mt-6">Approved company history, registration details, address, directors and licenses have not been supplied and are intentionally not displayed.</x-alert>
        </x-card>
    </div>
</section>
@endsection
