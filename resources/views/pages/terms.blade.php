@extends('layouts.public')
@section('title', 'Terms | WAKS SOLAR')
@section('content')
<section class="border-b border-warm-border bg-ivory py-12 lg:py-16">
    <div class="container-wide">
        <x-breadcrumb :items="[['label' => 'Home', 'url' => route('home')], ['label' => 'Terms']]" />
        <x-section-heading eyebrow="Shareholder terms" title="Website terms" />
    </div>
</section>
<section class="py-14 lg:py-20">
    <div class="container-wide max-w-3xl"><x-card><x-alert title="Shareholder terms are not yet available">No shareholder-offering terms have been approved for publication. Applications and payments will open only after formal terms are approved and published.</x-alert></x-card></div>
</section>
@endsection
