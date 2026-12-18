@extends('layouts.public')
@section('title', 'How Shareholding Works | WAKS SOLAR')
@section('content')
<section class="border-b border-warm-border bg-ivory py-12 lg:py-16">
    <div class="container-wide">
        <x-breadcrumb :items="[['label' => 'Home', 'url' => route('home')], ['label' => 'How Shareholding Works']]" />
        <x-section-heading eyebrow="Shareholding process" title="How shareholding works" description="A deliberate, reviewed sequence for applications and ownership." />
    </div>
</section>
<section class="py-14 lg:py-20">
    <div class="container-wide">
        <ol class="grid gap-px border border-warm-border bg-warm-border md:grid-cols-2 lg:grid-cols-4">
            @foreach([
                ['title' => 'Register and verify', 'text' => 'Create an account and complete required identity and verification steps.'],
                ['title' => 'Choose a department', 'text' => 'Select one business department for an independent application.'],
                ['title' => 'Review approved terms', 'text' => 'Review the currently approved offer and the accepted level terms.'],
                ['title' => 'Submit an application', 'text' => 'Record the department, contribution level, amount, terms version and status.'],
                ['title' => 'Payment is reconciled', 'text' => 'A payment is matched and reviewed through verified provider records.'],
                ['title' => 'Ownership is approved', 'text' => 'An authorized administrator separately approves ownership allocation.'],
                ['title' => 'Certificate is issued', 'text' => 'A separate certificate is issued for approved department ownership.'],
            ] as $step)
                <li class="min-h-64 bg-ivory p-6">
                    <span class="text-xs font-bold tracking-[0.14em] text-gold">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                    <h2 class="mt-16 font-display text-3xl leading-8">{{ $step['title'] }}</h2>
                    <p class="mt-4 text-sm leading-6 text-stone">{{ $step['text'] }}</p>
                </li>
            @endforeach
        </ol>
        <x-alert title="Important ownership protection" class="mt-8">
            Registration, application submission or payment does not by itself prove ownership. Ownership exists only after the separate administrative approval step.
        </x-alert>
    </div>
</section>
@endsection
