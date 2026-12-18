@extends('layouts.public')
@section('title', 'Terms | WAKS SOLAR')
@section('content')
<section class="border-b border-warm-border bg-ivory py-12 lg:py-16">
    <div class="container-wide">
        <x-breadcrumb :items="[['label' => 'Home', 'url' => route('home')], ['label' => 'Terms']]" />
        <x-section-heading eyebrow="Policy placeholder" title="Website terms" />
    </div>
</section>
<section class="py-14 lg:py-20">
    <div class="container-wide max-w-3xl"><x-card><x-alert title="Draft terms">No offering terms are active. Formal terms must be approved and supplied before applications or payments are enabled.</x-alert></x-card></div>
</section>
@endsection
