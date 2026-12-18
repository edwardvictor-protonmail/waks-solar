@extends('layouts.public')
@section('title', 'Contact | WAKS SOLAR')
@section('content')
<section class="border-b border-warm-border bg-ivory py-12 lg:py-16">
    <div class="container-wide">
        <x-breadcrumb :items="[['label' => 'Home', 'url' => route('home')], ['label' => 'Contact']]" />
        <x-section-heading eyebrow="Communication" title="Contact" />
    </div>
</section>
<section class="py-14 lg:py-20">
    <div class="container-wide max-w-3xl">
        <x-card><x-alert title="Official contact details pending">No company address or telephone number is published until the authorized company representative supplies it.</x-alert></x-card>
    </div>
</section>
@endsection
