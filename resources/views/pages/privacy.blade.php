@extends('layouts.public')
@section('title', 'Privacy | WAKS SOLAR')
@section('content')
<section class="border-b border-warm-border bg-ivory py-12 lg:py-16">
    <div class="container-wide">
        <x-breadcrumb :items="[['label' => 'Home', 'url' => route('home')], ['label' => 'Privacy']]" />
        <x-section-heading eyebrow="Policy placeholder" title="Privacy notice" />
    </div>
</section>
<section class="py-14 lg:py-20">
    <div class="container-wide max-w-3xl"><x-card><x-alert title="Draft policy">This public-site privacy notice is awaiting company and qualified legal/privacy review before account or identity data is collected.</x-alert></x-card></div>
</section>
@endsection
