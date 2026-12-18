@extends('layouts.public')
@section('title', 'Transparency | WAKS SOLAR')
@section('content')
<section class="border-b border-warm-border bg-ivory py-12 lg:py-16">
    <div class="container-wide">
        <x-breadcrumb :items="[['label' => 'Home', 'url' => route('home')], ['label' => 'Transparency']]" />
        <x-section-heading eyebrow="Records and disclosures" title="Transparency without invented metrics" description="Official records will be shown only after approval and reconciliation." />
    </div>
</section>
<section class="py-14 lg:py-20">
    <div class="container-wide grid gap-8 lg:grid-cols-3">
        <x-card><h2 class="font-display text-3xl">Approved reports</h2><p class="mt-4 leading-7 text-stone">Department financial reports will appear only when an authorized company representative approves them.</p></x-card>
        <x-card><h2 class="font-display text-3xl">Verified contributions</h2><p class="mt-4 leading-7 text-stone">Contribution totals must be based on reconciled payment records, not submitted applications alone.</p></x-card>
        <x-card><h2 class="font-display text-3xl">Approved distributions</h2><p class="mt-4 leading-7 text-stone">No distribution is shown or calculated until a formal company decision supplies the authorized rules and record.</p></x-card>
    </div>
</section>
@endsection
